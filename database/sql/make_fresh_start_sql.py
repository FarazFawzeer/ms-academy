"""
Fresh start (client, 2 Dec 2026): builds database/sql/2026_12_fresh_start.sql from the client's
student sheet. The system starts in January 2027, so every student joins on 1 Jan 2027 with no
payments, no attendance and no dues. Coaches, coach days and logins are kept. It also adds the
players.school / players.health_notes columns (same as migration 2026_12_02_000001) and the
practice days of January 2027 (Fridays for Friday players, Sundays for Sunday players).

    python -I database/sql/make_fresh_start_sql.py "F:/Nexas/Untitled spreadsheet.xlsx" database/sql/2026_12_fresh_start.sql

Sheet columns: Name of player | Date of birth | Age | School | Parent | Contact number | Health info
(the Age column is ignored: the app works out the age group from the date of birth)

Dates of birth: the sheet was typed day/month/year in a month/day/year spreadsheet. Dates whose day
was 13 or more stayed text ("16/08/2016"); the others were turned into real dates with day and
month swapped (typed 02/07/2015 = 2 July, stored as 7 Feb). So real dates shown as mm/dd are swapped
back; text dates are read day/month/year; year-first entries (2012.11.17, 2010/09/02) are kept.
"""
import datetime
import re
import secrets
import string
import sys

import openpyxl

SRC, OUT = sys.argv[1], sys.argv[2]
JOINED = '2027-01-01'
DAYS = 'fri,sun'          # the sheet has no training days: everyone Fri + Sun, staff change it later
GUARDIAN = 'Parent'       # no parent names in the sheet (the field is required in the app)
PREFIX = 'MS'
PRACTICE_MONTH = (2027, 1)            # Fridays + Sundays of this month go on the schedule
START, END = '16:00:00', '17:30:00'   # default times in config/academy.php training_days
COUNTRY_NOTE = re.compile(r'^(qatar|uae|maldives?|dubai|oman|saudi)\b', re.I)  # phone notes, not health
STAMP = '2026-12-02 09:00:00'


def clean_name(v):
    words = re.sub(r'\s+', ' ', str(v)).strip().split(' ')
    out = []
    for w in words:
        if w.islower():
            w = w[0].upper() + w[1:]
        elif w.isupper() and len(w) > 3:
            w = w.capitalize()
        out.append(w)
    return ' '.join(out)


def parse_dob(cell):
    v = cell.value
    if v is None or str(v).strip() == '':
        return None, 'no date of birth'
    if isinstance(v, datetime.datetime):
        fmt = (cell.number_format or '').lower()
        if fmt.startswith('m'):                      # typed d/m/y, read as m/d/y: swap back
            return datetime.date(v.year, v.day, v.month), 'swapped'
        return v.date(), None
    s = str(v).strip()
    m = re.fullmatch(r'(\d{4})\s*[-./]\s*(\d{1,2})\s*[-./]\s*(\d{1,2})', s)   # year first
    if m:
        return datetime.date(int(m[1]), int(m[2]), int(m[3])), None
    m = re.fullmatch(r'(\d{1,2})\s*[-./]\s*(\d{1,2})\s*[-./]?\s*(\d{4})', s)  # day/month/year
    if m:
        return datetime.date(int(m[3]), int(m[2]), int(m[1])), ('fixed typo' if s.count('/') == 1 else None)
    return None, 'cannot read date "%s"' % s


def clean_phone(v):
    if v is None:
        return None
    d = re.sub(r'\D', '', str(int(v)) if isinstance(v, float) else str(v))
    if len(d) == 9:
        return '0' + d
    if len(d) == 10 and d.startswith('0'):
        return d
    if len(d) == 11 and d.startswith('94'):
        return '0' + d[2:]
    if len(d) >= 10:                                  # overseas (Qatar, UAE, Maldives)
        return '+' + d
    return None


def text(v):
    return re.sub(r'\s+', ' ', str(v)).strip() if v is not None and str(v).strip() else None


def token():
    abc = string.ascii_uppercase + string.digits
    return ''.join(secrets.choice(abc) for _ in range(12))


def q(s):
    return 'NULL' if s is None else "'" + str(s).replace('\\', '\\\\').replace("'", "''") + "'"


def add_column(col, ddl):
    return (
        "SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS\n"
        "           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'players' AND COLUMN_NAME = '%s');\n"
        "SET @s := IF(@c = 0, 'ALTER TABLE `players` ADD COLUMN %s', 'SELECT 1');\n"
        "PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;" % (col, ddl)
    )


# ---------------- read the sheet ----------------
ws = openpyxl.load_workbook(SRC).active
rows, skipped, notes = [], [], []
tokens = set()
for r in ws.iter_rows(min_row=2):
    name = r[0].value
    if name is None or str(name).strip() == '':
        continue
    name = clean_name(name)
    dob, why = parse_dob(r[1])
    phone = clean_phone(r[5].value)
    health = text(r[6].value)
    if health and COUNTRY_NOTE.match(health):
        health = None                                 # "Qatar num": the phone already has the country code
    school = text(r[3].value)
    if dob is None or phone is None:
        skipped.append((r[0].row, name, why or 'no phone number'))
        continue
    if why:
        notes.append((r[0].row, name, dob, why))
    t = token()
    while t in tokens:
        t = token()
    tokens.add(t)
    rows.append(dict(name=name, dob=dob, phone=phone, token=t, health=health,
                     school=clean_name(school) if school else None))

# ---------------- players ----------------
base = datetime.datetime(2026, 12, 2, 9, 0, 0)
values = []
for i, p in enumerate(rows, 1):
    created = (base + datetime.timedelta(seconds=i)).strftime('%Y-%m-%d %H:%M:%S')  # keeps sheet order
    values.append('  (%d, %s, %s, %s, %s, NULL, %s, %s, %s, %s, %s, NULL, %s, 0, 0, NULL, 1, %s, %s)' % (
        i, q('%s-%04d' % (PREFIX, i)), q(p['token']), q(p['name']), q(p['dob'].isoformat()),
        q(GUARDIAN), q(p['phone']), q(p['school']), q(p['health']), q(DAYS), q(JOINED), q(created), q(created)))

# ---------------- January practice days ----------------
y, mo = PRACTICE_MONTH
practice = []
d = datetime.date(y, mo, 1)
while d.month == mo:
    if d.weekday() in (4, 6):                         # Friday, Sunday
        slot = 'fri' if d.weekday() == 4 else 'sun'
        practice.append("  ('%s', '%s', '%s', '%s', '%s', 0, NULL, NULL, '%s', '%s')" % (
            slot, d, d, START, END, STAMP, STAMP))
    d += datetime.timedelta(days=1)
month_name = datetime.date(y, mo, 1).strftime('%B %Y')

sql = """-- =====================================================================================
-- MS Football Academy - FRESH START with the client's student list (2 Dec 2026)
-- Paste into phpMyAdmin > SQL.  BACK UP FIRST (phpMyAdmin > Export).
-- Upload the code from 2 Dec 2026 (School / Health notes) at the same time.
--
-- DELETES: all players, attendance, absences, payments (and reminders) and every practice day.
-- KEEPS:   logins (users), coaches, coach daily attendance and salary days.
-- ADDS:    School and Health notes fields on the player.
--          {n} students from the client's sheet, numbered MS-0001 to MS-{n:04d} in sheet order,
--          joined 1 Jan 2027, Friday + Sunday, 0 sessions, no payments, no dues, active.
--          Parent name "Parent" (not in the sheet) - change it on the player's Edit page.
--          Practice days: every Friday and Sunday of {month}, 4:00-5:30 PM (Friday players on
--          Fridays, Sunday players on Sundays). Change, cancel or add more on Practice Schedule.
-- Running it again starts fresh again (anything added after the first run is deleted).
-- Old ID cards stop working: print new ones (Players > Print ID Cards).
-- Generated by database/sql/make_fresh_start_sql.py - do not edit by hand.
-- =====================================================================================

SET NAMES utf8mb4;

-- 1) new player fields (skipped when they are already there)
{columns}
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_02_000001_add_school_and_health_to_players', x.b
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS b FROM `migrations`) x
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_02_000001_add_school_and_health_to_players');

-- 2) clear the old data and load the new list
START TRANSACTION;

DELETE FROM `absences`;
DELETE FROM `attendances`;
DELETE FROM `payments`;
DELETE FROM `practice_sessions`;
DELETE FROM `players`;

INSERT INTO `players`
  (`id`, `player_no`, `qr_token`, `name`, `dob`, `phone`, `guardian_name`, `guardian_phone`, `school`, `health_notes`,
   `training_days`, `photo_path`, `joined_at`, `sessions_balance`, `reminder_pending`, `last_reminded_at`, `is_active`,
   `created_at`, `updated_at`)
VALUES
{players};

INSERT INTO `practice_sessions`
  (`slot`, `planned_date`, `session_date`, `start_time`, `end_time`, `is_cancelled`, `note`, `closed_at`, `created_at`, `updated_at`)
VALUES
{practice};

COMMIT;

-- 3) numbering continues after the new list
ALTER TABLE `players` AUTO_INCREMENT = {next};
ALTER TABLE `attendances` AUTO_INCREMENT = 1;
ALTER TABLE `absences` AUTO_INCREMENT = 1;
ALTER TABLE `payments` AUTO_INCREMENT = 1;

SELECT (SELECT COUNT(*) FROM `players`) AS students_added, (SELECT COUNT(*) FROM `practice_sessions`) AS practice_days;
""".format(
    n=len(rows), month=month_name,
    columns='\n'.join([
        add_column('school', '`school` VARCHAR(120) NULL DEFAULT NULL AFTER `guardian_phone`'),
        add_column('health_notes', '`health_notes` VARCHAR(500) NULL DEFAULT NULL AFTER `school`'),
    ]),
    players=',\n'.join(values), practice=',\n'.join(practice), next=len(rows) + 1)

open(OUT, 'w', encoding='utf-8', newline='\n').write(sql)

# ---------------- report ----------------
print('students:', len(rows), ' practice days:', len(practice), '(' + month_name + ')')
print('\nNOT ADDED (no date of birth - add by hand):')
for row, name, why in skipped:
    print('  row %d  %s  - %s' % (row, name, why))
print('\nDATE OF BIRTH CORRECTED (%d):' % len(notes))
for row, name, dob, why in notes:
    print('  row %d  %-30s %s  (%s)' % (row, name, dob.strftime('%d/%m/%Y'), why))
print('\nHEALTH / SCHOOL saved:')
for i, p in enumerate(rows, 1):
    if p['health']:
        print('  MS-%04d %s: health "%s"' % (i, p['name'], p['health']))
    if p['school']:
        print('  MS-%04d %s: school "%s"' % (i, p['name'], p['school']))
