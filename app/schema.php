<?php
declare(strict_types=1);
function migrate(): void {
 $id=db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INTEGER PRIMARY KEY AUTOINCREMENT':'INTEGER PRIMARY KEY AUTO_INCREMENT';
 foreach([
 "CREATE TABLE IF NOT EXISTS admins(id $id,email VARCHAR(254) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL)",
 'CREATE TABLE IF NOT EXISTS settings(name VARCHAR(80) PRIMARY KEY,value TEXT NOT NULL)',
 'CREATE TABLE IF NOT EXISTS rate_limits(id VARCHAR(64) PRIMARY KEY,hits INTEGER NOT NULL,expires_at INTEGER NOT NULL)',
 "CREATE TABLE IF NOT EXISTS messages(id $id,token VARCHAR(64) NOT NULL UNIQUE,name VARCHAR(120) NOT NULL,email VARCHAR(254) NOT NULL,kind VARCHAR(40) NOT NULL,body TEXT NOT NULL,created_at INTEGER NOT NULL,mail_status VARCHAR(20) NOT NULL DEFAULT 'pending',mail_attempted_at INTEGER NOT NULL DEFAULT 0,recipients TEXT NOT NULL,is_read INTEGER NOT NULL DEFAULT 0)",
 "CREATE TABLE IF NOT EXISTS audio(id $id,title VARCHAR(180) NOT NULL,reference VARCHAR(120) NOT NULL,language VARCHAR(20) NOT NULL,topic VARCHAR(80) NOT NULL,verse_text TEXT NOT NULL,filename VARCHAR(80) NOT NULL,mime VARCHAR(80) NOT NULL,bytes INTEGER NOT NULL,published INTEGER NOT NULL DEFAULT 0,created_at INTEGER NOT NULL)"
 ] as $sql) db()->exec($sql);
 if(query('SELECT name FROM settings WHERE name=?',['recipient'])->fetchColumn()===false) save_setting('recipient','nicholson@nlfkarwar.org');
 if(query('SELECT name FROM settings WHERE name=?',['cc'])->fetchColumn()===false) save_setting('cc','');
}
