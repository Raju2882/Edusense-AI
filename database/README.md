# EduSense AI Database

This directory contains the database schema, seed data, and migrations for the EduSense AI application.

## Setup

To set up the database, follow these steps:

1. **Create the database:**
   - Open a MySQL client and run the following command to create the `edusense_ai` database:
     ```sql
     CREATE DATABASE IF NOT EXISTS edusense_ai;
     ```

2. **Import the schema:**
   - Use a MySQL client to import the `schema.sql` file into the `edusense_ai` database. This will create all the necessary tables.
     ```bash
     mysql -u your_username -p edusense_ai < schema.sql
     ```
     Replace `your_username` with your MySQL username. You will be prompted for your password.

3. **Seed the database:**
   - To populate the database with initial data, import the `seed.sql` file:
     ```bash
     mysql -u your_username -p edusense_ai < seed.sql
     ```

## Migrations

The `migrations` directory contains SQL scripts for applying incremental changes to the database schema. These scripts are intended to be run in order to update the database schema as the application evolves.

To apply a migration, run the corresponding SQL file against the `edusense_ai` database. For example, to apply the `001_add_student_bookmarks_table.sql` migration:

```bash
mysql -u your_username -p edusense_ai < migrations/001_add_student_bookmarks_table.sql
```
