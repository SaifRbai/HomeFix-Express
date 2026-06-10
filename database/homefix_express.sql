-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: homefix_express
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_admin_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,1,'Admin Homefix');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avis`
--

DROP TABLE IF EXISTS `avis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `avis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `note` tinyint(4) NOT NULL,
  `commentaire` text DEFAULT NULL,
  `date` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_client` int(11) NOT NULL,
  `id_prestataire` int(11) NOT NULL,
  `id_demande` int(11) NOT NULL,
  `bloque` tinyint(1) NOT NULL DEFAULT 0,
  `signale` tinyint(1) NOT NULL DEFAULT 0,
  `id_admin_moderateur` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_avis_demande` (`id_demande`),
  KEY `idx_avis_prest` (`id_prestataire`),
  KEY `fk_avis_client` (`id_client`),
  KEY `fk_avis_admin_moderateur` (`id_admin_moderateur`),
  CONSTRAINT `fk_avis_admin_moderateur` FOREIGN KEY (`id_admin_moderateur`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_avis_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_avis_dem` FOREIGN KEY (`id_demande`) REFERENCES `demandes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_avis_prest` FOREIGN KEY (`id_prestataire`) REFERENCES `prestataires` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_note` CHECK (`note` between 1 and 5)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avis`
--

LOCK TABLES `avis` WRITE;
/*!40000 ALTER TABLE `avis` DISABLE KEYS */;
INSERT INTO `avis` VALUES (1,5,'Ahmed est intervenu rapidement, travail propre et prix respecte.','2026-05-06 11:33:32',1,1,4,1,0,1),(2,2,'Contenu inapproprie bloque par l\'administrateur pour test.','2026-05-06 11:33:32',3,3,6,0,1,NULL);
/*!40000 ALTER TABLE `avis` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `after_avis_insert`
AFTER INSERT ON `avis`
FOR EACH ROW
BEGIN
  UPDATE `prestataires`
  SET
    `note_moyenne` = (SELECT ROUND(AVG(note), 2) FROM `avis` WHERE id_prestataire = NEW.id_prestataire AND bloque = 0),
    `nombre_avis`  = (SELECT COUNT(*) FROM `avis` WHERE id_prestataire = NEW.id_prestataire AND bloque = 0)
  WHERE `id` = NEW.id_prestataire;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `icone` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `couleur` varchar(7) DEFAULT '#2563EB',
  `id_admin_editeur` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_cat_admin_edit` (`id_admin_editeur`),
  CONSTRAINT `fk_cat_admin_edit` FOREIGN KEY (`id_admin_editeur`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Plomberie','wrench','Reparation et installation de plomberie','#1D4FD7',1),(2,'Électricité','zap','Travaux electriques et mise aux normes','#B45309',1),(3,'Peinture','paint-roller','Peinture interieure et exterieure','#6D28D9',1),(4,'Médecin','stethoscope','Consultations medicales a domicile','#BE123C',1),(5,'Mécanicien','cog','Reparation automobile multi-marques','#334155',1),(6,'Ménage','spray-can','Nettoyage et entretien menager','#0F766E',1),(7,'Jardinage','leaf','Entretien de jardin et espaces verts','#15803D',1);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clients`
--

DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_client_utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_client_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clients`
--

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES (1,2,'Yassine Mansour','+216 22 111 222','Tunis, Cite Olympique',NULL),(2,3,'Sonia Ben Amor','+216 25 333 444','La Marsa, Tunis',NULL),(3,4,'Hedi Gara','+216 28 555 666','Ariana, Centre-ville','img_69fb3b84e3bec6.48404840.png');
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contacts`
--

DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) DEFAULT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `sujet` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `id_admin_lecteur` int(11) DEFAULT NULL,
  `date_lecture` timestamp NULL DEFAULT NULL,
  `date_envoi` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lu` (`lu`),
  KEY `idx_date` (`date_envoi`),
  KEY `fk_contact_utilisateur` (`id_utilisateur`),
  KEY `fk_contact_admin_lecteur` (`id_admin_lecteur`),
  CONSTRAINT `fk_contact_admin_lecteur` FOREIGN KEY (`id_admin_lecteur`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_contact_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contacts`
--

LOCK TABLES `contacts` WRITE;
/*!40000 ALTER TABLE `contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `demandes`
--

DROP TABLE IF EXISTS `demandes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `demandes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `statut` enum('en_attente','negociation','acceptee','refusee','terminee','annulee') NOT NULL DEFAULT 'en_attente',
  `prix_propose` decimal(10,2) DEFAULT NULL,
  `prix_negocie` decimal(10,2) DEFAULT NULL,
  `horaire_propose` datetime DEFAULT NULL,
  `horaire_confirme` datetime DEFAULT NULL,
  `message_initial` text DEFAULT NULL,
  `id_client` int(11) NOT NULL,
  `id_prestataire` int(11) NOT NULL,
  `id_service` int(11) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_dem_statut` (`statut`),
  KEY `idx_dem_client` (`id_client`),
  KEY `idx_dem_prest` (`id_prestataire`),
  KEY `fk_dem_svc` (`id_service`),
  CONSTRAINT `fk_dem_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dem_prest` FOREIGN KEY (`id_prestataire`) REFERENCES `prestataires` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dem_svc` FOREIGN KEY (`id_service`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `demandes`
--

LOCK TABLES `demandes` WRITE;
/*!40000 ALTER TABLE `demandes` DISABLE KEYS */;
INSERT INTO `demandes` VALUES (1,'en_attente',35.00,NULL,'2026-05-15 09:00:00',NULL,'Bonjour, j\'ai une fuite sous mon evier de cuisine depuis hier soir.',1,1,1,'2026-04-26 09:00:00','2026-05-06 11:33:32'),(2,'negociation',80.00,65.00,'2026-05-14 14:00:00',NULL,'Bonjour, je souhaite une consultation medicale a domicile pour ma mere.',2,2,2,'2026-04-25 10:00:00','2026-05-06 11:33:32'),(3,'acceptee',60.00,60.00,'2026-05-13 10:30:00',NULL,'Consultation pour douleurs abdominales persistantes.',3,2,2,'2026-04-24 14:00:00','2026-05-06 11:33:32'),(4,'terminee',120.00,110.00,'2026-05-10 09:00:00',NULL,'Installation d\'un chauffe-eau de 100L.',1,1,1,'2026-04-20 08:00:00','2026-05-06 11:33:32'),(5,'refusee',40.00,NULL,'2026-05-09 16:00:00',NULL,'Installation electrique pour une nouvelle prise.',2,3,3,'2026-04-18 15:00:00','2026-05-06 11:33:32'),(6,'terminee',150.00,140.00,'2026-04-20 10:00:00',NULL,'Mise aux normes du tableau electrique.',3,3,3,'2026-04-19 13:00:00','2026-05-06 11:33:32');
/*!40000 ALTER TABLE `demandes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs_admin`
--

DROP TABLE IF EXISTS `logs_admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `logs_admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_admin` int(11) NOT NULL,
  `action` text NOT NULL,
  `cible` text DEFAULT NULL,
  `date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_log_admin` (`id_admin`),
  CONSTRAINT `fk_log_admin` FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_admin`
--

LOCK TABLES `logs_admin` WRITE;
/*!40000 ALTER TABLE `logs_admin` DISABLE KEYS */;
INSERT INTO `logs_admin` VALUES (1,1,'1','desactiver_user','2026-05-06 11:37:59'),(2,1,'1','activer_user','2026-05-06 11:38:02'),(3,1,'1','desactiver_user','2026-05-13 15:52:00'),(4,1,'1','activer_user','2026-05-13 15:52:04'),(5,1,'bannir_prestataire','prest_id=4 user_id=8','2026-05-13 15:52:10'),(6,1,'1','valider_prestataire','2026-05-13 15:52:12'),(7,1,'reactiver_prestataire','prest_id=4 user_id=8','2026-05-13 15:52:33'),(8,1,'debloquer','id=2','2026-05-13 15:53:23'),(9,1,'bloquer','id=1','2026-05-13 15:53:29'),(10,1,'debloquer','id=1','2026-05-13 15:54:34'),(11,1,'bloquer','id=1','2026-05-13 15:54:45'),(12,1,'debloquer','id=1','2026-05-13 15:56:50'),(13,1,'bloquer','id=1','2026-05-13 15:56:54'),(14,1,'debloquer','id=1','2026-05-13 15:58:15'),(15,1,'bloquer','id=1','2026-05-13 15:58:19'),(16,1,'debloquer','id=1','2026-05-13 16:13:01'),(17,1,'bloquer','id=1','2026-05-13 16:13:06');
/*!40000 ALTER TABLE `logs_admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contenu` text NOT NULL,
  `type` enum('texte','proposition_prix','proposition_horaire','systeme') NOT NULL DEFAULT 'texte',
  `valeur_proposition` varchar(100) DEFAULT NULL,
  `date_envoi` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_demande` int(11) NOT NULL,
  `id_expediteur` int(11) NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_msg_demande` (`id_demande`),
  KEY `fk_msg_exp` (`id_expediteur`),
  CONSTRAINT `fk_msg_dem` FOREIGN KEY (`id_demande`) REFERENCES `demandes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_exp` FOREIGN KEY (`id_expediteur`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,'Bonjour ! Bien recu votre demande. Je peux passer demain matin entre 8h et 10h.','texte',NULL,'2026-05-06 11:33:32',1,5,0),(2,'Parfait pour demain matin. La fuite est sous le lavabo de la cuisine.','texte',NULL,'2026-05-06 11:33:32',1,2,0),(3,'D\'accord, je prepare mon materiel.','texte',NULL,'2026-05-06 11:33:32',1,5,0),(4,'Bonjour, pour une consultation complete je propose 80 DT.','texte',NULL,'2026-05-06 11:33:32',2,6,0),(5,'C\'est au-dessus de mon budget. Pouvez-vous faire 65 DT ?','texte',NULL,'2026-05-06 11:33:32',2,3,0),(6,'Proposition de prix','proposition_prix','65','2026-05-06 11:33:32',2,6,0);
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prestataires`
--

DROP TABLE IF EXISTS `prestataires`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prestataires` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `id_service` int(11) DEFAULT NULL,
  `nom` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `type` enum('individu','agence') NOT NULL DEFAULT 'individu',
  `bio` text DEFAULT NULL,
  `formation` varchar(255) DEFAULT NULL,
  `tarif_base` decimal(10,2) NOT NULL DEFAULT 0.00,
  `localisation` varchar(200) DEFAULT NULL,
  `note_moyenne` decimal(3,2) NOT NULL DEFAULT 0.00,
  `nombre_avis` int(11) NOT NULL DEFAULT 0,
  `valide` tinyint(1) NOT NULL DEFAULT 0,
  `id_admin_valideur` int(11) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_prest_user` (`id_utilisateur`),
  KEY `idx_prest_service` (`id_service`),
  KEY `fk_prest_admin_valideur` (`id_admin_valideur`),
  CONSTRAINT `fk_prest_admin_valideur` FOREIGN KEY (`id_admin_valideur`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_prest_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prestataires`
--

LOCK TABLES `prestataires` WRITE;
/*!40000 ALTER TABLE `prestataires` DISABLE KEYS */;
INSERT INTO `prestataires` VALUES (1,5,1,'Ahmed Zaki','+216 23 100 200','Tunis, Belvedere',NULL,'individu','Plombier expert avec 15 ans d\'experience.','CAP Plomberie',35.00,'La Marsa, Tunis',5.00,1,1,1,'2026-05-06 11:33:32'),(2,6,2,'Meriem Dridi','+216 26 300 400','El Manar, Tunis',NULL,'individu','Medecin generaliste disponible a domicile.','Docteur en medecine',60.00,'El Manar, Tunis',4.80,0,1,1,'2026-05-06 11:33:32'),(3,7,3,'Walid Jendoubi','+216 24 500 600','Sfax, Centre',NULL,'individu','Electricien qualifie tous travaux neuf et renovation.','BTS Electricite',45.00,'Ariana',0.00,0,1,1,'2026-05-06 11:33:32'),(4,8,NULL,'Karim Bouazizi','+216 22 111 222','12 Rue des Roses, Tunis',NULL,'individu','Peintre professionnel avec 10 ans d\'expérience en peinture intérieure et extérieure.','CAP Peinture û CFPT Tunis',80.00,'Tunis',0.00,0,1,NULL,'2026-05-06 13:44:25'),(5,9,NULL,'Fatma Sellami','+216 25 333 444','7 Avenue Habib Bourguiba, Sousse',NULL,'individu','Spécialiste en ménage et nettoyage de domiciles et bureaux. Travail soigné garanti.','Certificat Nettoyage professionnel',50.00,'Sousse',0.00,0,1,NULL,'2026-05-06 13:44:25'),(6,10,NULL,'Nabil Trabelsi','+216 98 555 666','3 Rue du Jardin, Sfax',NULL,'individu','Jardinier passionné, entretien de jardins, taille et création d\'espaces verts.','BTS Horticulture û Sfax',65.00,'Sfax',0.00,0,1,NULL,'2026-05-06 13:44:25');
/*!40000 ALTER TABLE `prestataires` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `id_categorie` int(11) DEFAULT NULL,
  `id_prestataire` int(11) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_service_cat` (`id_categorie`),
  KEY `idx_service_prest` (`id_prestataire`),
  CONSTRAINT `fk_svc_cat` FOREIGN KEY (`id_categorie`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_svc_prest` FOREIGN KEY (`id_prestataire`) REFERENCES `prestataires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'Réparation de fuites','Intervention rapide pour tout type de fuite d\'eau : robinetterie, canalisations, joints et siphons.',35.00,'Reparation de fuite d\'eau.webp',1,1,1),(2,'Consultation médicale à domicile','Visite médicale complète à domicile, examen clinique, ordonnance et suivi du patient.',60.00,'consultation médicale à domicile.jpg',4,2,1),(3,'Installation électrique','Installation de tableaux électriques, mise aux normes, câblage et pose de prises et interrupteurs.',150.00,'Installation électrique compléte.jpeg',2,3,1),(4,'Peinture intérieure','Application de peinture pour murs et plafonds, préparation des surfaces et application de deux couches de peinture acrylique.',120.00,'Peinture intérieure.jpg',3,4,1),(5,'Peinture extérieure et façade','Ravalement de façade, traitement anti-humidité et application de peinture résistante aux intempéries.',180.00,'Peinture extérieure et façade.jpg',3,4,1),(6,'Pose de papier peint','Dépose de l\'ancien papier peint, préparation du mur et pose d\'un nouveau revêtement mural.',95.00,'Pose de papier peint.jpg',3,4,1),(7,'Ménage complet domicile','Nettoyage complet de votre logement : sols, vitres, sanitaires, cuisine et dépoussiérage général.',60.00,'Ménage complet domicile.webp',6,5,1),(8,'Nettoyage de bureaux','Entretien régulier de locaux professionnels : nettoyage des espaces de travail, sanitaires et parties communes.',75.00,'Nettoyage de bureaux.webp',6,5,1),(9,'Nettoyage après travaux','Évacuation des gravats et nettoyage en profondeur après rénovation ou construction.',110.00,'Nettoyage après travaux.jpg',6,5,1),(10,'Entretien de jardin','Tonte de la pelouse, désherbage, taille des haies et massifs, entretien régulier de votre espace vert.',70.00,'Entretien de jardin.jpg',7,6,1),(11,'Création d\'espace vert','Conception et réalisation de jardins : plantation, gazon, allées et aménagement paysager.',250.00,'Création d\'espace vert.png',7,6,1),(12,'Taille d\'arbres et d\'arbustes','Élagage, taille en forme et abattage de petits arbres avec évacuation des déchets verts.',85.00,'Taille d\'arbres et d\'arbustes.webp',7,6,1);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('client','prestataire','admin') NOT NULL DEFAULT 'client',
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp(),
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `id_admin_gestionnaire` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `fk_user_admin_gestion` (`id_admin_gestionnaire`),
  CONSTRAINT `fk_user_admin_gestion` FOREIGN KEY (`id_admin_gestionnaire`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `utilisateurs`
--

LOCK TABLES `utilisateurs` WRITE;
/*!40000 ALTER TABLE `utilisateurs` DISABLE KEYS */;
INSERT INTO `utilisateurs` VALUES (1,'admin@homefix-express.tn','$2y$10$48mNvSFbXxSjxtezXxSviu3wGSIq4JzbvTwbOOO70POOp4QyC5ph.','admin','2026-05-06 11:33:32',1,NULL),(2,'yassine@client.tn','$2y$10$48mNvSFbXxSjxtezXxSviu3wGSIq4JzbvTwbOOO70POOp4QyC5ph.','client','2026-05-06 11:33:32',1,NULL),(3,'sonia@client.tn','$2y$10$48mNvSFbXxSjxtezXxSviu3wGSIq4JzbvTwbOOO70POOp4QyC5ph.','client','2026-05-06 11:33:32',1,NULL),(4,'hedi@client.tn','$2y$10$48mNvSFbXxSjxtezXxSviu3wGSIq4JzbvTwbOOO70POOp4QyC5ph.','client','2026-05-06 11:33:32',1,NULL),(5,'ahmed@prestataire.tn','$2y$10$48mNvSFbXxSjxtezXxSviu3wGSIq4JzbvTwbOOO70POOp4QyC5ph.','prestataire','2026-05-06 11:33:32',1,NULL),(6,'meriem@prestataire.tn','$2y$10$48mNvSFbXxSjxtezXxSviu3wGSIq4JzbvTwbOOO70POOp4QyC5ph.','prestataire','2026-05-06 11:33:32',1,NULL),(7,'walid@prestataire.tn','$2y$10$48mNvSFbXxSjxtezXxSviu3wGSIq4JzbvTwbOOO70POOp4QyC5ph.','prestataire','2026-05-06 11:33:32',1,NULL),(8,'karim@prestataire.tn','75216c44a46bfff78f692d1fe695c02a407a2136625dcc17ca6cf3141e0c4c72','prestataire','2026-05-06 13:44:25',1,NULL),(9,'fatma@prestataire.tn','75216c44a46bfff78f692d1fe695c02a407a2136625dcc17ca6cf3141e0c4c72','prestataire','2026-05-06 13:44:25',1,NULL),(10,'nabil@prestataire.tn','75216c44a46bfff78f692d1fe695c02a407a2136625dcc17ca6cf3141e0c4c72','prestataire','2026-05-06 13:44:25',1,NULL);
/*!40000 ALTER TABLE `utilisateurs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-05-13 18:16:26
