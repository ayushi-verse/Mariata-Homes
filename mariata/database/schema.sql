-- Mariata Homes - physical schema matching Figure 3 of the report.
-- Import this file in phpMyAdmin (Import tab) or paste it into the SQL tab. Then import seed.sql.
DROP DATABASE IF EXISTS mariata;
CREATE DATABASE mariata CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mariata;

CREATE TABLE REFERRAL_TYPE (
  ReferralTypeID INT NOT NULL AUTO_INCREMENT,
  TypeName       VARCHAR(40) NOT NULL,
  PRIMARY KEY (ReferralTypeID),
  UNIQUE KEY uq_type_name (TypeName)
) ENGINE=InnoDB;

CREATE TABLE REFERRAL_SOURCE (
  ReferralSourceID INT NOT NULL AUTO_INCREMENT,
  ReferralTypeID   INT NOT NULL,
  SourceName       VARCHAR(120) NOT NULL,
  SourceAddress    VARCHAR(255) NULL,
  PRIMARY KEY (ReferralSourceID),
  CONSTRAINT fk_source_type FOREIGN KEY (ReferralTypeID)
    REFERENCES REFERRAL_TYPE (ReferralTypeID) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE CLIENT (
  ClientID             INT NOT NULL AUTO_INCREMENT,
  FullName             VARCHAR(100) NOT NULL,
  DOB                  DATE NOT NULL,
  Email                VARCHAR(254) NULL,
  Phone                VARCHAR(25) NULL,
  LastResidenceAddress VARCHAR(255) NULL,
  NextOfKinName        VARCHAR(100) NULL,
  NextOfKinPhone       VARCHAR(25) NULL,
  PhotoPath            VARCHAR(255) NULL,
  PRIMARY KEY (ClientID),
  KEY idx_client_name (FullName)
) ENGINE=InnoDB;

CREATE TABLE USER_ACCOUNT (
  AccountID    INT NOT NULL AUTO_INCREMENT,
  ClientID     INT NULL,
  Username     VARCHAR(50) NOT NULL,
  PasswordHash VARCHAR(255) NOT NULL,
  Role         ENUM('CLIENT','ADMIN') NOT NULL,
  IsActive     BOOLEAN NOT NULL DEFAULT TRUE,
  CreatedAt    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (AccountID),
  UNIQUE KEY uq_username (Username),
  UNIQUE KEY uq_account_client (ClientID),
  CONSTRAINT fk_account_client FOREIGN KEY (ClientID)
    REFERENCES CLIENT (ClientID) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ILLNESS (
  IllnessID   INT NOT NULL AUTO_INCREMENT,
  IllnessName VARCHAR(100) NOT NULL,
  PRIMARY KEY (IllnessID),
  UNIQUE KEY uq_illness_name (IllnessName)
) ENGINE=InnoDB;

CREATE TABLE CLIENT_ILLNESS (
  ClientID  INT NOT NULL,
  IllnessID INT NOT NULL,
  Notes     VARCHAR(255) NULL,
  PRIMARY KEY (ClientID, IllnessID),
  CONSTRAINT fk_ci_client  FOREIGN KEY (ClientID)  REFERENCES CLIENT (ClientID)   ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_ci_illness FOREIGN KEY (IllnessID) REFERENCES ILLNESS (IllnessID) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE APPLICATION (
  ApplicationID     INT NOT NULL AUTO_INCREMENT,
  ClientID          INT NOT NULL,
  ReferralSourceID  INT NOT NULL,
  ApplicationDate   DATE NOT NULL,
  ApplicationStatus ENUM('PENDING','UNDER_REVIEW','APPROVED','REJECTED','CLOSED') NOT NULL DEFAULT 'PENDING',
  AdminNotes        TEXT NULL,
  UpdatedAt         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ApplicationID),
  UNIQUE KEY uq_client_date (ClientID, ApplicationDate),
  CONSTRAINT fk_app_client FOREIGN KEY (ClientID)         REFERENCES CLIENT (ClientID)                 ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_app_source FOREIGN KEY (ReferralSourceID) REFERENCES REFERRAL_SOURCE (ReferralSourceID) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO REFERRAL_TYPE (TypeName) VALUES ('Homeless'),('Police'),('Immigration'),('Prison'),('Other');
INSERT INTO ILLNESS (IllnessName) VALUES ('Asthma'),('Diabetes'),('Epilepsy'),('Depression'),('Hypertension'),('Other');
