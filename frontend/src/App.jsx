import React, { useState, useEffect, useCallback } from 'react';
import Login from './components/Login';
import StudentList from './components/StudentList';
import StudentForm from './components/StudentForm';
import { studentAPI } from './services/api';
import './App.css';

function App() {
  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [students, setStudents] = useState([]);
  const [editingStudent, setEditingStudent] = useState(null);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState('');

  // Wrap fetchStudents in useCallback to avoid infinite re-renders
  const fetchStudents = useCallback(async () => {
    setLoading(true);
    try {
      const response = await studentAPI.getAll();
      if (response.status) {
        setStudents(response.students || []);
      } else {
        setMessage('Error fetching students: ' + response.message);
      }
    } catch (error) {
      setMessage('Error: ' + error.message);
      // If token is invalid, logout
      if (error.response?.status === 401) {
        handleLogout();
      }
    } finally {
      setLoading(false);
    }
  }, []);

  // Check if user is already logged in
  useEffect(() => {
    const token = localStorage.getItem('token');
    if (token) {
      setIsAuthenticated(true);
      fetchStudents();
    }
  }, [fetchStudents]); // Add fetchStudents to dependency array

  // Handle login
  const handleLogin = () => {
    setIsAuthenticated(true);
    fetchStudents();
  };

  // Handle logout
  const handleLogout = () => {
    localStorage.removeItem('token');
    setIsAuthenticated(false);
    setStudents([]);
    setEditingStudent(null);
    setMessage('');
  };

  // Handle add student
  const handleAddStudent = async (studentData) => {
    try {
      const response = await studentAPI.create(studentData);
      setMessage(response.message);
      
      if (response.status) {
        fetchStudents(); // Refresh the list
      }
    } catch (error) {
      setMessage('Error: ' + error.message);
      if (error.response?.status === 401) {
        handleLogout();
      }
    }
  };

  // Handle edit student
  const handleEditStudent = (student) => {
    setEditingStudent(student);
  };

  // Handle update student
  const handleUpdateStudent = async (studentData) => {
    try {
      const response = await studentAPI.update({
        ...studentData,
        id: editingStudent.id
      });
      setMessage(response.message);
      
      if (response.status) {
        setEditingStudent(null);
        fetchStudents(); // Refresh the list
      }
    } catch (error) {
      setMessage('Error: ' + error.message);
      if (error.response?.status === 401) {
        handleLogout();
      }
    }
  };

  // Handle delete student
  const handleDeleteStudent = async (id) => {
    if (window.confirm('Are you sure you want to delete this student?')) {
      try {
        const response = await studentAPI.delete(id);
        setMessage(response.message);
        
        if (response.status) {
          fetchStudents(); // Refresh the list
        }
      } catch (error) {
        setMessage('Error: ' + error.message);
        if (error.response?.status === 401) {
          handleLogout();
        }
      }
    }
  };

  // Cancel editing
  const handleCancelEdit = () => {
    setEditingStudent(null);
    setMessage('');
  };

  // If not authenticated, show login page
  if (!isAuthenticated) {
    return <Login onLogin={handleLogin} />;
  }

  return (
    <div className="App">
      {/* Header */}
      <header style={{ 
        backgroundColor: '#343a40',
        color: 'white',
        padding: '20px',
        marginBottom: '30px'
      }}>
        <div style={{ 
          maxWidth: '1200px', 
          margin: '0 auto',
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center'
        }}>
          <h1 style={{ margin: 0, fontSize: '28px' }}>
            🎓 Student Management System
          </h1>
          <button 
            onClick={handleLogout}
            style={{
              padding: '8px 16px',
              backgroundColor: '#dc3545',
              color: 'white',
              border: 'none',
              borderRadius: '4px',
              cursor: 'pointer',
              fontSize: '14px'
            }}
          >
            Logout
          </button>
        </div>
      </header>

      {/* Main Content */}
      <main style={{ 
        maxWidth: '1200px', 
        margin: '0 auto',
        padding: '0 20px'
      }}>
        {/* Message Display */}
        {message && (
          <div style={{ 
            padding: '15px', 
            margin: '20px 0',
            borderRadius: '4px',
            backgroundColor: message.includes('Error') ? '#f8d7da' : '#d4edda',
            color: message.includes('Error') ? '#721c24' : '#155724',
            border: `1px solid ${message.includes('Error') ? '#f5c6cb' : '#c3e6cb'}`
          }}>
            {message}
          </div>
        )}

        {/* Student Form - Show when NOT editing or always show add form */}
        {!editingStudent && (
          <StudentForm onSubmit={handleAddStudent} />
        )}

        {/* Edit Form - Show when editing */}
        {editingStudent && (
          <StudentForm
            student={editingStudent}
            onSubmit={handleUpdateStudent}
            onCancel={handleCancelEdit}
          />
        )}

        {/* Students List */}
        {loading ? (
          <div style={{ 
            textAlign: 'center', 
            padding: '40px',
            fontSize: '18px',
            color: '#666'
          }}>
            Loading students...
          </div>
        ) : (
          <StudentList
            students={students}
            onEdit={handleEditStudent}
            onDelete={handleDeleteStudent}
          />
        )}
      </main>

      {/* Footer */}
      <footer style={{ 
        marginTop: '50px',
        padding: '20px',
        backgroundColor: '#f8f9fa',
        textAlign: 'center',
        color: '#666',
        borderTop: '1px solid #dee2e6'
      }}>
        <p>Student Management System &copy; 2024</p>
      </footer>
    </div>
  );
}

export default App;