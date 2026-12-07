<?php
/*
 * CONFIG pro Docker. V kontejneru se tímto souborem při sestavení přepíše app/config/config.class.php.
 * Hodnoty musí odpovídat službě "db" v docker-compose.yml.
 */
namespace App\Config;

class Config
{
    public const DB_HOST = 'db';          // název služby s databází v docker-compose.yml
    public const DB_PORT = '3306';
    public const DB_NAME = 'zvirata';
    public const DB_USER = 'zoo';
    public const DB_PASS = 'zoo_heslo';
    public const DEBUG = false;
}