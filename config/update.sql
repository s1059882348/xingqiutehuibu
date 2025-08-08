

-- 2020-05-22
alter table xm_member add column `youhui_dan_num` tinyint(5) default 0 comment '剩余优惠订单数';
-- 2020-05-23
alter table xm_member drop youhui_dan_num;
alter table xm_member_ship drop dan_num;
-- 2020-06-07
ALTER TABLE xm_shop ADD COLUMN `address` VARCHAR(300) DEFAULT '' COMMENT '商家地址';
-- 2020-06-14
ALTER TABLE xm_member CHANGE nickname nickname VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '' COMMENT '微信昵称';

-- 2020-06-29
ALTER TABLE xm_withdraw ADD COLUMN check_type TINYINT(1) DEFAULT 0 COMMENT '1系统，2人工';
ALTER TABLE xm_shop_activity ADD COLUMN qrcode VARCHAR(300) DEFAULT '' COMMENT '二维码';
ALTER TABLE xm_shop_activity ADD COLUMN link VARCHAR(300) DEFAULT '' COMMENT '原文链接';












