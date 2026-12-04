<?php
declare(strict_types=1);
require_once __DIR__ . '/Database.php';

class Resource
{
    public const TYPES = [
        'lecture_note'   => 'Lecture Note',
        'slide'          => 'Slides',
        'question_paper' => 'Question Paper',
        'book'           => 'Book',
        'other'          => 'Other',
    ];
    private const SORTS = [
        'new'       => 'r.created_at DESC',
        'rating'    => 'avg_rating DESC, rating_count DESC',
        'downloads' => 'r.download_count DESC',
    ];

    /**
     * Search + filter + pagination in one place.
     * $f   : q, department, course, semester, type, sort   (from the URL)
     * $opt : status (string|null), owner (int|null), bookmarkedBy (int|null), viewer (int)
     * Returns [rows, totalRows]. The same WHERE clause is used for the count and the data.
     */
    public static function list(array $f, array $opt, int $page, int $per = 10): array
    {
        $where = [];
        $p = [];
        if (!empty($opt['status'])) { $where[] = 'r.status = ?'; $p[] = $opt['status']; }
        if (!empty($opt['owner'])) { $where[] = 'r.user_id = ?'; $p[] = (int) $opt['owner']; }
        if (!empty($opt['bookmarkedBy'])) {
            $where[] = 'r.id IN (SELECT resource_id FROM bookmarks WHERE user_id = ?)';
            $p[] = (int) $opt['bookmarkedBy'];
        }
        if (!empty($f['q'])) {
            $where[] = '(r.title LIKE ? OR r.topic LIKE ? OR r.description LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like);
        }
        if (!empty($f['department'])) { $where[] = 'c.department_id = ?'; $p[] = (int) $f['department']; }
        if (!empty($f['course']))     { $where[] = 'c.course_code LIKE ?'; $p[] = '%' . $f['course'] . '%'; }
        if (!empty($f['semester']))   { $where[] = 'c.semester = ?'; $p[] = (int) $f['semester']; }
        if (!empty($f['type']) && isset(self::TYPES[$f['type']])) { $where[] = 'r.resource_type = ?'; $p[] = $f['type']; }

        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $from = 'FROM resources r JOIN courses c ON c.id = r.course_id
                 JOIN departments d ON d.id = c.department_id JOIN users u ON u.id = r.user_id';

        $total = (int) Database::value("SELECT COUNT(*) $from $w", $p);

        $order = self::SORTS[$f['sort'] ?? 'new'] ?? self::SORTS['new'];
        $per = max(1, $per);
        $offset = (max(1, $page) - 1) * $per;
        $sql = "SELECT r.*, c.course_code, c.title AS course_title, c.semester, d.code AS dept_code, u.full_name AS uploader,
                  (SELECT ROUND(AVG(rating),1) FROM ratings WHERE resource_id = r.id) AS avg_rating,
                  (SELECT COUNT(*) FROM ratings WHERE resource_id = r.id) AS rating_count,
                  (SELECT COUNT(*) FROM bookmarks b WHERE b.resource_id = r.id AND b.user_id = ?) AS is_bookmarked
                $from $w ORDER BY $order LIMIT " . (int) $per . ' OFFSET ' . (int) $offset;
        $rows = Database::all($sql, array_merge([(int) ($opt['viewer'] ?? 0)], $p));
        return [$rows, $total];
    }

    public static function find(int $id, int $viewer = 0): ?array
    {
        return Database::one(
            'SELECT r.*, c.course_code, c.title AS course_title, c.semester, d.name AS dept_name, u.full_name AS uploader,
               (SELECT ROUND(AVG(rating),1) FROM ratings WHERE resource_id = r.id) AS avg_rating,
               (SELECT COUNT(*) FROM ratings WHERE resource_id = r.id) AS rating_count,
               (SELECT COUNT(*) FROM bookmarks b WHERE b.resource_id = r.id AND b.user_id = ?) AS is_bookmarked
             FROM resources r JOIN courses c ON c.id = r.course_id
             JOIN departments d ON d.id = c.department_id JOIN users u ON u.id = r.user_id
             WHERE r.id = ?',
            [$viewer, $id]
        );
    }

    public static function create(array $d): int
    {
        Database::run(
            'INSERT INTO resources (user_id, course_id, title, description, topic, resource_type, exam_year, file_path, file_name, file_size, file_hash)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$d['user_id'], $d['course_id'], $d['title'], $d['description'], $d['topic'], $d['resource_type'],
             $d['exam_year'], $d['file_path'], $d['file_name'], $d['file_size'], $d['file_hash']]
        );
        return Database::lastId();
    }

    /** Editing sends a student's resource back to the review queue (admins keep the status). */
    public static function update(int $id, array $d, bool $resetStatus): void
    {
        $sql = 'UPDATE resources SET course_id = ?, title = ?, description = ?, topic = ?, resource_type = ?, exam_year = ?'
             . ($resetStatus ? ", status = 'pending', rejection_reason = NULL" : '') . ' WHERE id = ?';
        Database::run($sql, [$d['course_id'], $d['title'], $d['description'], $d['topic'], $d['resource_type'], $d['exam_year'], $id]);
    }

    public static function delete(int $id): void
    {
        $r = Database::one('SELECT file_path FROM resources WHERE id = ?', [$id]);
        if ($r) {
            $file = __DIR__ . '/../uploads/resources/' . basename($r['file_path']);
            if (is_file($file)) { @unlink($file); }
            Database::run('DELETE FROM resources WHERE id = ?', [$id]);
        }
    }
}
