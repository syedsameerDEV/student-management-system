<?php
class StudentController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Fetch all students
    public function getAll() {
        $stmt = $this->pdo->prepare("SELECT * FROM students");
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return ["status" => true, "students" => $students];
    }

    // Add new student
    public function add($data, $created_by) {
        if (!isset($data['name'], $data['email'], $data['roll_no'], $data['course'], $data['year'])) {
            return ["status" => false, "message" => "All fields are required"];
        }

        $stmt = $this->pdo->prepare("INSERT INTO students (name, email, roll_no, course, year, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $result = $stmt->execute([
            $data['name'],
            $data['email'],
            $data['roll_no'],
            $data['course'],
            $data['year'],
            $created_by
        ]);

        if ($result) {
            return ["status" => true, "message" => "Student added successfully"];
        } else {
            return ["status" => false, "message" => "Failed to add student"];
        }
    }

    // Update student
    public function update($data) {
        if (!isset($data['id'], $data['name'], $data['email'], $data['roll_no'], $data['course'], $data['year'])) {
            return ["status" => false, "message" => "All fields are required"];
        }

        $stmt = $this->pdo->prepare("UPDATE students SET name=?, email=?, roll_no=?, course=?, year=?, updated_at=NOW() WHERE id=?");
        $result = $stmt->execute([
            $data['name'],
            $data['email'],
            $data['roll_no'],
            $data['course'],
            $data['year'],
            $data['id']
        ]);

        if ($result) {
            return ["status" => true, "message" => "Student updated successfully"];
        } else {
            return ["status" => false, "message" => "Failed to update student"];
        }
    }

    // Delete student
    public function delete($id) {
        if (!$id) {
            return ["status" => false, "message" => "Student ID is required"];
        }

        $stmt = $this->pdo->prepare("DELETE FROM students WHERE id=?");
        $result = $stmt->execute([$id]);

        if ($result) {
            return ["status" => true, "message" => "Student deleted successfully"];
        } else {
            return ["status" => false, "message" => "Failed to delete student"];
        }
    }
}
?>



