<?php
$pdo = new PDO("sqlite:" . __DIR__ . "/donnee/quizzeo.sqlite");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("PRAGMA foreign_keys = ON");