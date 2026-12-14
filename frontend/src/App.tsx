import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { I18nProvider } from './i18n/I18nContext';
import { ToastProvider } from './components/ToastProvider';
import { AuthProvider } from './features/auth/AuthContext';
import { Navbar } from './components/Navbar';
import { Footer } from './components/Footer';
import { GuestOnlyRoute, ProtectedRoute } from './components/ProtectedRoute';
import { HomePage } from './pages/HomePage';
import { FindDoctorPage } from './pages/FindDoctorPage';
import { FindHospitalPage } from './pages/FindHospitalPage';
import { AuthPage } from './pages/AuthPage';
import { VerifyOtpPage } from './pages/VerifyOtpPage';
import { ForgotPasswordPage } from './pages/ForgotPasswordPage';
import { ResetPasswordPage } from './pages/ResetPasswordPage';
import { BookDoctorPage } from './pages/BookDoctorPage';
import { BookHospitalPage } from './pages/BookHospitalPage';
import { MyAppointmentsPage } from './pages/MyAppointmentsPage';
import { ProfilePage } from './pages/ProfilePage';
import { EmergencyPage } from './pages/EmergencyPage';
import { ChatPage } from './pages/ChatPage';
import { DoctorDashboardPage } from './pages/DoctorDashboardPage';
import { HospitalDashboardPage } from './pages/HospitalDashboardPage';
import { SystemAdminDashboardPage } from './pages/SystemAdminDashboardPage';

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30_000,
      retry: 1,
      refetchOnWindowFocus: false,
    },
  },
});

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <I18nProvider>
        <ToastProvider>
          <AuthProvider>
            <BrowserRouter>
              <div className="min-h-screen flex flex-col w-full max-w-full overflow-x-clip">
                <Navbar />
                <main className="flex-1 min-w-0">
                  <Routes>
                    <Route path="/" element={<HomePage />} />
                    <Route path="/home" element={<Navigate to="/" replace />} />
                    <Route path="/doctors" element={<FindDoctorPage />} />
                    <Route path="/hospitals" element={<FindHospitalPage />} />
                    <Route
                      path="/login"
                      element={
                        <GuestOnlyRoute>
                          <AuthPage />
                        </GuestOnlyRoute>
                      }
                    />
                    <Route
                      path="/verify"
                      element={
                        <GuestOnlyRoute>
                          <VerifyOtpPage />
                        </GuestOnlyRoute>
                      }
                    />
                    <Route
                      path="/forgot-password"
                      element={
                        <GuestOnlyRoute>
                          <ForgotPasswordPage />
                        </GuestOnlyRoute>
                      }
                    />
                    <Route
                      path="/reset-password"
                      element={
                        <GuestOnlyRoute>
                          <ResetPasswordPage />
                        </GuestOnlyRoute>
                      }
                    />
                    <Route path="/emergency" element={<EmergencyPage />} />
                    <Route path="/chat" element={<ChatPage />} />

                    <Route
                      path="/booking/doctor/:doctorId"
                      element={
                        <ProtectedRoute allowedRoles={['user']}>
                          <BookDoctorPage />
                        </ProtectedRoute>
                      }
                    />
                    <Route
                      path="/booking/hospital/:hospitalId"
                      element={
                        <ProtectedRoute allowedRoles={['user']}>
                          <BookHospitalPage />
                        </ProtectedRoute>
                      }
                    />
                    <Route
                      path="/appointments"
                      element={
                        <ProtectedRoute allowedRoles={['user']}>
                          <MyAppointmentsPage />
                        </ProtectedRoute>
                      }
                    />
                    <Route
                      path="/profile"
                      element={
                        <ProtectedRoute allowedRoles={['user']}>
                          <ProfilePage />
                        </ProtectedRoute>
                      }
                    />
                    <Route
                      path="/doctor-dashboard"
                      element={
                        <ProtectedRoute allowedRoles={['doctor']}>
                          <DoctorDashboardPage />
                        </ProtectedRoute>
                      }
                    />
                    <Route
                      path="/hospital-dashboard"
                      element={
                        <ProtectedRoute allowedRoles={['hospital']}>
                          <HospitalDashboardPage />
                        </ProtectedRoute>
                      }
                    />
                    <Route
                      path="/system-admin"
                      element={
                        <ProtectedRoute allowedRoles={['system']}>
                          <SystemAdminDashboardPage />
                        </ProtectedRoute>
                      }
                    />
                    <Route path="*" element={<Navigate to="/" replace />} />
                  </Routes>
                </main>
                <Footer />
              </div>
            </BrowserRouter>
          </AuthProvider>
        </ToastProvider>
      </I18nProvider>
    </QueryClientProvider>
  );
}

export default App;
