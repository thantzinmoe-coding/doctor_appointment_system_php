export type UserRole = 'user' | 'doctor' | 'hospital' | 'system';

export interface AuthUser {
  actorId: number;
  role: UserRole;
  name: string;
  email: string;
  hospitalId: number | null;
  profileImage: string;
}

export interface Doctor {
  doctor_id: number;
  name: string;
  job_type: string;
  credential: string;
  gender: 'Male' | 'Female' | 'Other' | string;
  consultation_fee: number;
  profile: string;
  profile_image: string;
  experience: string;
  email?: string;
}

export interface Hospital {
  hospital_id: number;
  name: string;
  location: string;
  specialty: string | null;
  contact: string | null;
  rating: number | null;
  emergency_services: number | null;
  profile_image: string;
}

export interface AvailabilitySlot {
  id: number;
  doctor_id: number;
  hospital_id: number;
  available_day: string;
  available_time: string;
}

export interface AppointmentItem {
  id: number;
  doctor_id: number;
  doctor_name: string;
  hospital_id: number;
  hospital_name: string;
  useremail: string;
  appointment_date: string;
  start_time: string;
  end_time: string;
  patient_name: string;
  symptoms: string;
  token_number: number;
}

export interface CompletedAppointmentItem {
  id: number;
  doctor_id: number;
  hospital_id: number;
  hospital_name: string;
  patient_name: string;
  appointment_date: string;
  start_time: string;
  end_time: string;
  symptoms: string;
}

export interface EmergencyRequest {
  id: number;
  hospital_id?: number;
  patient_name: string;
  symptoms: string;
  division: string;
  township: string;
  street: string;
  latitude: string | null;
  longitude: string | null;
  submitted_at: string;
}

export interface ChatMessage {
  id: number;
  username: string;
  message: string;
  created_at: string;
}

export interface HomeOverview {
  totalHospitals: number;
  totalDoctors: number;
  featuredHospitals: Hospital[];
  featuredDoctors: Doctor[];
}

export interface HospitalDoctorScheduleItem {
  id: number;
  doctor_id: number;
  name: string;
  job_type: string;
  available_day: string;
  available_time: string;
  total_appointments: number;
}

export interface HospitalAdminOverview {
  hospital: {
    hospital_id: number;
    name: string;
    location: string;
    profile_image: string;
  };
  totalDoctors: number;
  totalAppointments: number;
  totalEmergencies: number;
  doctors: HospitalDoctorScheduleItem[];
  emergencyRequests: EmergencyRequest[];
}

export interface SystemAdminOverview {
  totalHospitals: number;
  totalDoctors: number;
  totalEmergencyRequests: number;
  hospitals: Hospital[];
  doctors: Doctor[];
  emergencyRequests: EmergencyRequest[];
}
