-- ============================================================
-- SmartTourismKSA — Bilingual Column Migration
-- Safe to run multiple times (uses IF NOT EXISTS pattern)
-- Run via: php database/run_bilingual_migration.php
-- ============================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- ============================================================
-- TABLE: place — add placeTitle_ar/en, placeDesc_ar/en
-- ============================================================
ALTER TABLE `place`
  ADD COLUMN IF NOT EXISTS `placeTitle_en` VARCHAR(200) NULL AFTER `placeTitle`,
  ADD COLUMN IF NOT EXISTS `placeTitle_ar` VARCHAR(200) NULL AFTER `placeTitle_en`,
  ADD COLUMN IF NOT EXISTS `placeDesc_en`  TEXT        NULL AFTER `placeDesc`,
  ADD COLUMN IF NOT EXISTS `placeDesc_ar`  TEXT        NULL AFTER `placeDesc_en`;

-- Seed English from existing column (only where _en is empty)
UPDATE `place` SET `placeTitle_en` = `placeTitle` WHERE `placeTitle_en` IS NULL OR `placeTitle_en` = '';
UPDATE `place` SET `placeDesc_en`  = `placeDesc`  WHERE `placeDesc_en`  IS NULL OR `placeDesc_en`  = '';

-- ============================================================
-- TABLE: grouptrip — add tripTitle_ar/en, tripDesc_ar/en
-- ============================================================
ALTER TABLE `grouptrip`
  ADD COLUMN IF NOT EXISTS `tripTitle_en` VARCHAR(200) NULL AFTER `tripTitle`,
  ADD COLUMN IF NOT EXISTS `tripTitle_ar` VARCHAR(200) NULL AFTER `tripTitle_en`,
  ADD COLUMN IF NOT EXISTS `tripDesc_en`  TEXT        NULL AFTER `tripDesc`,
  ADD COLUMN IF NOT EXISTS `tripDesc_ar`  TEXT        NULL AFTER `tripDesc_en`;

UPDATE `grouptrip` SET `tripTitle_en` = `tripTitle` WHERE `tripTitle_en` IS NULL OR `tripTitle_en` = '';
UPDATE `grouptrip` SET `tripDesc_en`  = `tripDesc`  WHERE `tripDesc_en`  IS NULL OR `tripDesc_en`  = '';

-- ============================================================
-- TABLE: event — add eventTitle_ar/en, eventDesc_ar/en
-- ============================================================
ALTER TABLE `event`
  ADD COLUMN IF NOT EXISTS `eventTitle_en` VARCHAR(200) NULL AFTER `eventTitle`,
  ADD COLUMN IF NOT EXISTS `eventTitle_ar` VARCHAR(200) NULL AFTER `eventTitle_en`,
  ADD COLUMN IF NOT EXISTS `eventDesc_en`  TEXT        NULL AFTER `eventDesc`,
  ADD COLUMN IF NOT EXISTS `eventDesc_ar`  TEXT        NULL AFTER `eventDesc_en`;

UPDATE `event` SET `eventTitle_en` = `eventTitle` WHERE `eventTitle_en` IS NULL OR `eventTitle_en` = '';
UPDATE `event` SET `eventDesc_en`  = `eventDesc`  WHERE `eventDesc_en`  IS NULL OR `eventDesc_en`  = '';

-- ============================================================
-- TABLE: activities — add name_ar, name_en
-- ============================================================
ALTER TABLE `activities`
  ADD COLUMN IF NOT EXISTS `name_en` VARCHAR(100) NULL AFTER `name`,
  ADD COLUMN IF NOT EXISTS `name_ar` VARCHAR(100) NULL AFTER `name_en`;

UPDATE `activities` SET `name_en` = `name` WHERE `name_en` IS NULL OR `name_en` = '';

-- ============================================================
-- TABLE: cities — add name_ar, name_en, desc_ar, desc_en
-- ============================================================
ALTER TABLE `cities`
  ADD COLUMN IF NOT EXISTS `name_en`  VARCHAR(100) NULL AFTER `name`,
  ADD COLUMN IF NOT EXISTS `name_ar`  VARCHAR(100) NULL AFTER `name_en`,
  ADD COLUMN IF NOT EXISTS `desc_en`  TEXT         NULL AFTER `description`,
  ADD COLUMN IF NOT EXISTS `desc_ar`  TEXT         NULL AFTER `desc_en`;

UPDATE `cities` SET `name_en` = `name`        WHERE `name_en` IS NULL OR `name_en` = '';
UPDATE `cities` SET `desc_en` = `description` WHERE `desc_en` IS NULL OR `desc_en` = '';

-- Pre-fill Arabic city names from known mapping
UPDATE `cities` SET `name_ar` = 'الرياض'           WHERE `name` IN ('Riyadh')         AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'جدة'              WHERE `name` IN ('Jeddah')         AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'مكة المكرمة'     WHERE `name` IN ('Mecca')          AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'المدينة المنورة'  WHERE `name` IN ('Medina')         AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'العلا'            WHERE `name` IN ('AlUla','Al-Ula') AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'أبها'             WHERE `name` IN ('Abha')           AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'الطائف'           WHERE `name` IN ('Taif')           AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'الباحة'           WHERE `name` IN ('Baha')           AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'جازان'            WHERE `name` IN ('Jazan')          AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'ينبع'             WHERE `name` IN ('Yanbu')          AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'أملج'             WHERE `name` IN ('Umluj')          AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'الدمام'           WHERE `name` IN ('Dammam')         AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'الخبر'            WHERE `name` IN ('Khobar')         AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'الأحساء'          WHERE `name` IN ('Al Ahsa')        AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'تبوك'             WHERE `name` IN ('Tabuk')          AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'القصيم'           WHERE `name` IN ('Qassim')         AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `cities` SET `name_ar` = 'نيوم'             WHERE `name` IN ('Neom','NEOM')    AND (`name_ar` IS NULL OR `name_ar` = '');

-- ============================================================
-- TABLE: categories — add name_ar, name_en
-- ============================================================
ALTER TABLE `categories`
  ADD COLUMN IF NOT EXISTS `name_en` VARCHAR(100) NULL AFTER `name`,
  ADD COLUMN IF NOT EXISTS `name_ar` VARCHAR(100) NULL AFTER `name_en`;

UPDATE `categories` SET `name_en` = `name` WHERE `name_en` IS NULL OR `name_en` = '';

-- Pre-fill Arabic category names
UPDATE `categories` SET `name_ar` = 'ترفيهي'        WHERE LOWER(`name`) = 'entertainment' AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `categories` SET `name_ar` = 'طبيعي وصحراء'  WHERE LOWER(`name`) = 'natural'        AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `categories` SET `name_ar` = 'تراثي وثقافي'  WHERE LOWER(`name`) = 'heritage'       AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `categories` SET `name_ar` = 'بحري'           WHERE LOWER(`name`) = 'marine'         AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `categories` SET `name_ar` = 'تسوق'           WHERE LOWER(`name`) = 'shopping'       AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `categories` SET `name_ar` = 'ديني'           WHERE LOWER(`name`) = 'religious'      AND (`name_ar` IS NULL OR `name_ar` = '');
UPDATE `categories` SET `name_ar` = 'مغامرات'        WHERE LOWER(`name`) = 'adventure'      AND (`name_ar` IS NULL OR `name_ar` = '');

-- ============================================================
-- TABLE: photo — add title_ar/en, photoDesc_ar/en
-- ============================================================
ALTER TABLE `photo`
  ADD COLUMN IF NOT EXISTS `title_en`     VARCHAR(200) NULL AFTER `title`,
  ADD COLUMN IF NOT EXISTS `title_ar`     VARCHAR(200) NULL AFTER `title_en`,
  ADD COLUMN IF NOT EXISTS `photoDesc_en` VARCHAR(255) NULL AFTER `photoDesc`,
  ADD COLUMN IF NOT EXISTS `photoDesc_ar` VARCHAR(255) NULL AFTER `photoDesc_en`;

UPDATE `photo` SET `title_en`     = `title`     WHERE `title_en`     IS NULL OR `title_en`     = '';
UPDATE `photo` SET `photoDesc_en` = `photoDesc` WHERE `photoDesc_en` IS NULL OR `photoDesc_en` = '';
