# Gestion scolaire

Application web de gestion scolaire : inscriptions, notes, bulletins PDF, absences, paiements et reçus PDF, emploi du temps et tableau de bord.

## Technique

- Backend : Laravel 13 (migrations, Eloquent, Form Requests, Policies, tests PHPUnit).
- Frontend : Vue 3 + Inertia + Tailwind CSS.
- Base de données : SQLite en développement (MySQL ou PostgreSQL possible via `.env`).
- PDF : générateur interne sans dépendance externe.

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

## Comptes de démonstration

Mot de passe pour tous les comptes : `password`.

| Rôle | E-mail |
| --- | --- |
| Administrateur | admin@ecole.test |
| Secrétariat / comptable | secretariat@ecole.test |
| Enseignants | prof1@ecole.test à prof4@ecole.test |
| Élèves | eleve1@ecole.test à eleve32@ecole.test |
| Parents | parent1@ecole.test à parent16@ecole.test |

## Tests

```bash
php artisan test
```

Les tests couvrent les droits d'accès par rôle, le calcul des moyennes et des rangs, la règle de la période clôturée et les paiements (plafond du solde, reçus, droits d'accès).
