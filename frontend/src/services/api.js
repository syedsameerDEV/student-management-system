import axios from "axios";
const API_BASE_URL = "http://localhost/task-1/backend/routes/api.php";

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    "Content-Type": "application/json",
  },
});

// Add token to requests
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem("token");
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Auth API
export const authAPI = {
  login: async (email, password) => {
    const response = await api.post("", {
      action: "login",
      resource: "auth",
      email,
      password,
    });
    return response.data;
  },

  signup: async (username, email, password) => {
    const response = await api.post("", {
      action: "signup",
      resource: "auth",
      username,
      email,
      password,
    });
    return response.data;
  },
};

// Students API
export const studentAPI = {
  getAll: async () => {
    const response = await api.get("", {
      params: { action: "get" },
    });
    return response.data;
  },

  create: async (studentData) => {
    const response = await api.post("", {
      action: "add",
      name: studentData.name,
      email: studentData.email,
      roll_no: studentData.roll_no,
      course: studentData.course,
      year: studentData.year,
    });
    return response.data;
  },

  update: async (studentData) => {
    const response = await api.post("", {
      action: "update",
      id: studentData.id,
      name: studentData.name,
      email: studentData.email,
      roll_no: studentData.roll_no,
      course: studentData.course,
      year: studentData.year,
    });
    return response.data;
  },

  delete: async (id) => {
    const response = await api.post("", {
      action: "delete",
      id: id,
    });
    return response.data;
  },
};

export default api;
