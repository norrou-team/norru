-- Script SQL pour ajouter la colonne p_video à la table tbl_product
-- Exécutez ce script dans phpMyAdmin ou votre gestionnaire MySQL

ALTER TABLE `tbl_product` ADD `p_video` VARCHAR(255) NULL AFTER `p_featured_photo`;
