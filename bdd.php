<?php

    $host = "aws-0-eu-west-1.pooler.supabase.com";
    $port = "5432";
    $dbname = "postgres";
    $user = "postgres.juchscepjnalqzqudvxe";
    $password = "ManjalSassi";

    try {
        $bdd = new PDO(
            "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require",
            $user,
            $password
        );

        $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $bdd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Erreur de connexion à la base de données : " . $e->getMessage());
    }
?>