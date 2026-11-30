-- SmilePro-procedures voor MySQL.
-- De applicatie gebruikt SQLite. SQLite kan deze procedures niet aanmaken of uitvoeren.
-- Op MySQL: mysql -u root -p smilepro < database/procedures/smilepro.sql

DROP PROCEDURE IF EXISTS sp_PatientZoeken;
DROP PROCEDURE IF EXISTS sp_VolgendPatientnummer;
DROP PROCEDURE IF EXISTS sp_PatientToevoegen;
DROP PROCEDURE IF EXISTS sp_AankomendeAfspraken;
DROP PROCEDURE IF EXISTS sp_AfspraakInplannen;

DELIMITER $$

-- Actieve patiënten op naam of patiëntnummer.
-- Een lege zoekterm geeft geen rijen terug. % en _ in de term blijven gewone tekens.
CREATE PROCEDURE sp_PatientZoeken(
    IN p_zoekterm VARCHAR(150),
    IN p_zoektype VARCHAR(20)
)
BEGIN
    DECLARE v_term VARCHAR(150);
    DECLARE v_patroon VARCHAR(310);

    SET v_term = TRIM(p_zoekterm);
    SET v_patroon = CONCAT(
        '%',
        REPLACE(REPLACE(REPLACE(v_term, '\\', '\\\\'), '%', '\\%'), '_', '\\_'),
        '%'
    );

    IF v_term = '' THEN
        SELECT
            Id,
            Patientnummer,
            Voornaam,
            Achternaam,
            Geboortedatum
        FROM `Patient`
        WHERE 1 = 0;
    ELSEIF p_zoektype = 'patientnummer' THEN
        SELECT
            Id,
            Patientnummer,
            Voornaam,
            Achternaam,
            Geboortedatum
        FROM `Patient`
        WHERE IsActief = 1
          AND Patientnummer LIKE v_patroon ESCAPE '\\'
        ORDER BY Achternaam, Voornaam;
    ELSE
        SELECT
            Id,
            Patientnummer,
            Voornaam,
            Achternaam,
            Geboortedatum
        FROM `Patient`
        WHERE IsActief = 1
          AND (
              Voornaam LIKE v_patroon ESCAPE '\\'
              OR Achternaam LIKE v_patroon ESCAPE '\\'
              OR CONCAT(Voornaam, ' ', Achternaam) LIKE v_patroon ESCAPE '\\'
          )
        ORDER BY Achternaam, Voornaam;
    END IF;
END$$

-- Eerstvolgende vrije nummer vanaf P-10001. Bestaande nummers worden overgeslagen.
CREATE PROCEDURE sp_VolgendPatientnummer()
BEGIN
    DECLARE v_nummer INT DEFAULT 10001;
    DECLARE v_kandidaat VARCHAR(20);

    zoek_nummer: LOOP
        SET v_kandidaat = CONCAT('P-', LPAD(v_nummer, 5, '0'));

        IF NOT EXISTS (SELECT 1 FROM `Patient` WHERE Patientnummer = v_kandidaat) THEN
            LEAVE zoek_nummer;
        END IF;

        SET v_nummer = v_nummer + 1;
    END LOOP;

    SELECT v_kandidaat AS Patientnummer;
END$$

-- Slaat een patiëntkaart op, zonder inlogaccount.
-- Dezelfde voornaam, achternaam en geboortedatum is dezelfde persoon.
CREATE PROCEDURE sp_PatientToevoegen(
    IN p_voornaam VARCHAR(100),
    IN p_achternaam VARCHAR(100),
    IN p_geboortedatum DATE,
    IN p_telefoonnummer VARCHAR(20),
    IN p_emailadres VARCHAR(150),
    IN p_straat VARCHAR(100),
    IN p_huisnummer VARCHAR(10),
    IN p_postcode VARCHAR(10),
    IN p_woonplaats VARCHAR(100)
)
BEGIN
    DECLARE v_voornaam VARCHAR(100);
    DECLARE v_achternaam VARCHAR(100);
    DECLARE v_email VARCHAR(150);
    DECLARE v_postcode VARCHAR(10);
    DECLARE v_nummer INT DEFAULT 10001;
    DECLARE v_patientnummer VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET v_voornaam = TRIM(p_voornaam);
    SET v_achternaam = TRIM(p_achternaam);
    SET v_email = LOWER(TRIM(p_emailadres));
    SET v_postcode = UPPER(REPLACE(TRIM(p_postcode), ' ', ''));
    SET v_postcode = CONCAT(LEFT(v_postcode, 4), ' ', SUBSTRING(v_postcode, 5, 2));

    IF v_voornaam = '' OR v_achternaam = '' OR p_geboortedatum IS NULL OR p_geboortedatum >= CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vul geldige persoonsgegevens in. De geboortedatum moet in het verleden liggen.';
    END IF;

    IF v_email = '' OR v_postcode NOT REGEXP '^[0-9]{4} [A-Za-z]{2}$' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vul een geldig e-mailadres en een postcode als 1234 AB in.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM `Patient`
        WHERE Emailadres = v_email
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dit e-mailadres is al in gebruik.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM `Patient`
        WHERE Voornaam = v_voornaam
          AND Achternaam = v_achternaam
          AND Geboortedatum = p_geboortedatum
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Deze patiënt staat al geregistreerd.';
    END IF;

    START TRANSACTION;

    zoek_nummer: LOOP
        SET v_patientnummer = CONCAT('P-', LPAD(v_nummer, 5, '0'));

        IF NOT EXISTS (SELECT 1 FROM `Patient` WHERE Patientnummer = v_patientnummer FOR UPDATE) THEN
            LEAVE zoek_nummer;
        END IF;

        SET v_nummer = v_nummer + 1;
    END LOOP;

    INSERT INTO `Patient` (
        Patientnummer,
        Voornaam,
        Achternaam,
        Geboortedatum,
        Telefoonnummer,
        Emailadres,
        Straat,
        Huisnummer,
        Postcode,
        Woonplaats,
        IsActief
    ) VALUES (
        v_patientnummer,
        v_voornaam,
        v_achternaam,
        p_geboortedatum,
        NULLIF(TRIM(p_telefoonnummer), ''),
        v_email,
        TRIM(p_straat),
        TRIM(p_huisnummer),
        v_postcode,
        TRIM(p_woonplaats),
        1
    );

    COMMIT;

    SELECT LAST_INSERT_ID() AS Id, v_patientnummer AS Patientnummer;
END$$

-- Afspraken van één patiënt die nog moeten beginnen.
-- p_datum en p_tijd zijn de klok van de praktijk. Datum en tijd staan in aparte kolommen.
CREATE PROCEDURE sp_AankomendeAfspraken(
    IN p_patient_id INT,
    IN p_datum DATE,
    IN p_tijd TIME
)
BEGIN
    SELECT
        a.Id,
        a.Datum,
        a.Tijd,
        a.Behandeling,
        TRIM(CONCAT(m.Voornaam, ' ', m.Achternaam)) AS Behandelaar
    FROM `Afspraak` a
    JOIN `Medewerker` m ON m.Id = a.MedewerkerId
    WHERE a.PatientId = p_patient_id
      AND (
          a.Datum > p_datum
          OR (a.Datum = p_datum AND a.Tijd >= p_tijd)
      )
    ORDER BY a.Datum, a.Tijd;
END$$

-- Plant een controle bij een tandarts of een gebitsreiniging bij een mondhygiënist.
-- Een patiënt stuurt zijn Id. Een assistent stuurt een patiëntnummer.
-- p_nu is de klok van de praktijk. Blokken zijn 30 minuten, op werkdagen van 09:00 tot 17:00.
CREATE PROCEDURE sp_AfspraakInplannen(
    IN p_patient_id INT,
    IN p_patientnummer VARCHAR(20),
    IN p_medewerker_id INT,
    IN p_datum DATE,
    IN p_tijd TIME,
    IN p_behandeling VARCHAR(100),
    IN p_nu DATETIME
)
BEGIN
    DECLARE v_patient_id INT;
    DECLARE v_rol VARCHAR(50);
    DECLARE v_einde TIME;

    -- SELECT INTO zonder rij stopt anders met een databasefout, vóór de eigen melding.
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_patient_id = NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_behandeling = 'Controle' THEN
        SET v_rol = 'Tandarts';
    ELSEIF p_behandeling = 'Gebitsreiniging' THEN
        SET v_rol = 'Mondhygiënist';
    ELSE
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kies een geldig afspraaktype.';
    END IF;

    IF p_datum < DATE(p_nu) OR DAYOFWEEK(p_datum) IN (1, 7) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kies een geldige werkdag vanaf vandaag.';
    END IF;

    IF p_tijd < '09:00:00'
        OR p_tijd > '16:30:00'
        OR MINUTE(p_tijd) NOT IN (0, 30)
        OR SECOND(p_tijd) <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kies een geldig tijdstip.';
    END IF;

    IF p_datum = DATE(p_nu) AND p_tijd <= TIME(p_nu) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dit tijdstip is niet (meer) beschikbaar. Kies een ander tijdstip.';
    END IF;

    SET v_einde = ADDTIME(p_tijd, '00:30:00');

    START TRANSACTION;

    IF p_patientnummer IS NOT NULL AND TRIM(p_patientnummer) <> '' THEN
        SELECT Id INTO v_patient_id
        FROM `Patient`
        WHERE Patientnummer = TRIM(p_patientnummer)
          AND IsActief = 1
        FOR UPDATE;
    ELSE
        SELECT Id INTO v_patient_id
        FROM `Patient`
        WHERE Id = p_patient_id
          AND IsActief = 1
        FOR UPDATE;
    END IF;

    IF v_patient_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Er is geen actieve patiënt gevonden.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM `Medewerker` m
        JOIN `Gebruiker` g ON g.Id = m.GebruikerId
        JOIN `Rol` r ON r.Id = g.RolId
        WHERE m.Id = p_medewerker_id
          AND m.IsActief = 1
          AND g.IsActief = 1
          AND r.IsActief = 1
          AND r.Naam = v_rol
        FOR UPDATE
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Deze behandelaar is niet beschikbaar voor dit afspraaktype.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM `Afspraak`
        WHERE Datum = p_datum
          AND (MedewerkerId = p_medewerker_id OR PatientId = v_patient_id)
          AND Tijd < v_einde
          AND ADDTIME(Tijd, '00:30:00') > p_tijd
        FOR UPDATE
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dit tijdstip is niet (meer) beschikbaar. Kies een ander tijdstip.';
    END IF;

    INSERT INTO `Afspraak` (PatientId, MedewerkerId, Datum, Tijd, Behandeling)
    VALUES (v_patient_id, p_medewerker_id, p_datum, p_tijd, p_behandeling);

    COMMIT;

    SELECT
        LAST_INSERT_ID() AS Id,
        v_patient_id AS PatientId,
        p_medewerker_id AS MedewerkerId,
        p_datum AS Datum,
        p_tijd AS Tijd,
        p_behandeling AS Behandeling;
END$$

DELIMITER ;
