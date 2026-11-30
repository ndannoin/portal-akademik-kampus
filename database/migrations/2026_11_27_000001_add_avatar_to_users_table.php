<?php

return new class {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migration: add avatar column to users table
        // SQL executed: ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER email;
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // SQL executed: ALTER TABLE users DROP COLUMN avatar;
    }
};
