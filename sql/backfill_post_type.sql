-- CampusFind: ONE-TIME backfill for items.post_type
--
-- Use this only if you already ran an older migration_admin.sql that added
-- post_type with DEFAULT 'Lost' (so every old post, even "found" ones, became 'Lost').
-- Paste into phpMyAdmin > SQL tab (select your database first).
--
-- Rule: a post becomes 'Found' when its description has a "found" word
-- (found / pawa gese / paisi / peyechi / kuriye ...) and NO "lost" word
-- (lost / harai / hariye / missing / khuje pacchi ...). Everything else stays 'Lost'.
--
-- @cutoff: only posts created BEFORE this time are touched, so posts made after the
-- Lost/Found field went live (where the user picked the type) are never changed.
-- Set it to the date/time you first ran the migration. Leaving it as NOW() checks every post.

SET @cutoff = NOW();   -- e.g. SET @cutoff = '2026-12-10 00:00:00';

-- 1) Preview: which posts will change
SELECT id, created_at, LEFT(description, 80) AS description
  FROM items
 WHERE post_type = 'Lost'
   AND created_at <= @cutoff
   AND LOWER(description) REGEXP 'found|pawa ?(ge|gi)|paisi|peyechi|peyesi|kuriye'
   AND NOT LOWER(description) REGEXP 'lost|harai|hariye|haray|missing|khuje pac|khuja jac';

-- 2) Apply
UPDATE items
   SET post_type = 'Found'
 WHERE post_type = 'Lost'
   AND created_at <= @cutoff
   AND LOWER(description) REGEXP 'found|pawa ?(ge|gi)|paisi|peyechi|peyesi|kuriye'
   AND NOT LOWER(description) REGEXP 'lost|harai|hariye|haray|missing|khuje pac|khuja jac';

-- 3) Check the result
SELECT post_type, COUNT(*) AS posts FROM items GROUP BY post_type;
