<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Seed data: 5 categories, 10 authors, 30 books.
 * ISBN-13 values are synthetic but have valid checksums.
 */
final class Version20261213120000 extends AbstractMigration
{
    /** [name, description] */
    private const CATEGORIES = [
        ['Novel', 'Long-form prose fiction.'],
        ['Poetry', 'Poems and poetic collections.'],
        ['Drama', 'Plays and dramatic works.'],
        ['Science Fiction', 'Stories about science, technology and the future.'],
        ['Fantasy', 'Stories set in imaginary worlds.'],
    ];

    /** [firstName, lastName, birthYear, country] */
    private const AUTHORS = [
        ['Taras', 'Shevchenko', 1814, 'Ukraine'],
        ['Lesya', 'Ukrainka', 1871, 'Ukraine'],
        ['Ivan', 'Franko', 1856, 'Ukraine'],
        ['Mykhailo', 'Kotsiubynsky', 1864, 'Ukraine'],
        ['George', 'Orwell', 1903, 'United Kingdom'],
        ['Isaac', 'Asimov', 1920, 'USA'],
        ['Ray', 'Bradbury', 1920, 'USA'],
        ['John Ronald Reuel', 'Tolkien', 1892, 'United Kingdom'],
        ['Ursula', 'Le Guin', 1929, 'USA'],
        ['William', 'Shakespeare', 1564, 'England'],
    ];

    /** [title, isbn, publishedYear, pages, copies, category name, author last name] */
    private const BOOKS = [
        ['Kobzar', '9780000000019', 1840, 320, 5, 'Poetry', 'Shevchenko'],
        ['Haidamaky', '9780000000026', 1841, 140, 2, 'Poetry', 'Shevchenko'],
        ['Kateryna', '9780000000033', 1838, 96, 1, 'Poetry', 'Shevchenko'],
        ['The Forest Song', '9780000000040', 1911, 160, 4, 'Drama', 'Ukrainka'],
        ['The Stone Host', '9780000000057', 1912, 128, 2, 'Drama', 'Ukrainka'],
        ['Cassandra', '9780000000064', 1907, 112, 1, 'Drama', 'Ukrainka'],
        ['Boa Constrictor', '9780000000071', 1878, 180, 3, 'Novel', 'Franko'],
        ['Zakhar Berkut', '9780000000088', 1883, 240, 4, 'Novel', 'Franko'],
        ['Moses', '9780000000095', 1905, 104, 2, 'Poetry', 'Franko'],
        ['Shadows of Forgotten Ancestors', '9780000000101', 1911, 136, 3, 'Novel', 'Kotsiubynsky'],
        ['Fata Morgana', '9780000000118', 1910, 210, 2, 'Novel', 'Kotsiubynsky'],
        ['Intermezzo', '9780000000125', 1908, 64, 1, 'Novel', 'Kotsiubynsky'],
        ['Nineteen Eighty-Four', '9780000000132', 1949, 328, 5, 'Novel', 'Orwell'],
        ['Animal Farm', '9780000000149', 1945, 112, 4, 'Novel', 'Orwell'],
        ['Burmese Days', '9780000000156', 1934, 300, 1, 'Novel', 'Orwell'],
        ['Foundation', '9780000000163', 1951, 255, 3, 'Science Fiction', 'Asimov'],
        ['I, Robot', '9780000000170', 1950, 253, 3, 'Science Fiction', 'Asimov'],
        ['The End of Eternity', '9780000000187', 1955, 191, 2, 'Science Fiction', 'Asimov'],
        ['Fahrenheit 451', '9780000000194', 1953, 158, 5, 'Science Fiction', 'Bradbury'],
        ['The Martian Chronicles', '9780000000200', 1950, 222, 2, 'Science Fiction', 'Bradbury'],
        ['Dandelion Wine', '9780000000217', 1957, 281, 1, 'Novel', 'Bradbury'],
        ['The Hobbit', '9780000000224', 1937, 310, 5, 'Fantasy', 'Tolkien'],
        ['The Fellowship of the Ring', '9780000000231', 1954, 423, 3, 'Fantasy', 'Tolkien'],
        ['The Silmarillion', '9780000000248', 1977, 365, 2, 'Fantasy', 'Tolkien'],
        ['A Wizard of Earthsea', '9780000000255', 1968, 183, 3, 'Fantasy', 'Le Guin'],
        ['The Left Hand of Darkness', '9780000000262', 1969, 286, 2, 'Science Fiction', 'Le Guin'],
        ['The Dispossessed', '9780000000279', 1974, 387, 1, 'Science Fiction', 'Le Guin'],
        ['Hamlet', '9780000000286', 1603, 342, 4, 'Drama', 'Shakespeare'],
        ['Macbeth', '9780000000293', 1623, 249, 3, 'Drama', 'Shakespeare'],
        ['Romeo and Juliet', '9780000000309', 1597, 283, 2, 'Drama', 'Shakespeare'],
    ];

    public function getDescription(): string
    {
        return 'Seed categories, authors and books';
    }

    public function up(Schema $schema): void
    {
        foreach (self::CATEGORIES as [$name, $description]) {
            $this->addSql(
                'INSERT INTO category (name, description) VALUES (:name, :description)',
                ['name' => $name, 'description' => $description],
            );
        }

        foreach (self::AUTHORS as [$firstName, $lastName, $birthYear, $country]) {
            $this->addSql(
                'INSERT INTO author (first_name, last_name, birth_year, country) VALUES (:firstName, :lastName, :birthYear, :country)',
                ['firstName' => $firstName, 'lastName' => $lastName, 'birthYear' => $birthYear, 'country' => $country],
            );
        }

        foreach (self::BOOKS as [$title, $isbn, $year, $pages, $copies, $category, $author]) {
            $this->addSql(
                'INSERT INTO book (title, isbn, published_year, pages, total_copies, available_copies, created_at, category_id, author_id)
                 VALUES (:title, :isbn, :year, :pages, :copies, :copies, CURRENT_TIMESTAMP,
                    (SELECT id FROM category WHERE name = :category),
                    (SELECT id FROM author WHERE last_name = :author))',
                ['title' => $title, 'isbn' => $isbn, 'year' => $year, 'pages' => $pages, 'copies' => $copies, 'category' => $category, 'author' => $author],
            );
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::BOOKS as [, $isbn]) {
            $this->addSql('DELETE FROM book WHERE isbn = :isbn', ['isbn' => $isbn]);
        }
        foreach (self::AUTHORS as [$firstName, $lastName]) {
            $this->addSql('DELETE FROM author WHERE first_name = :firstName AND last_name = :lastName', ['firstName' => $firstName, 'lastName' => $lastName]);
        }
        foreach (self::CATEGORIES as [$name]) {
            $this->addSql('DELETE FROM category WHERE name = :name', ['name' => $name]);
        }
    }
}
