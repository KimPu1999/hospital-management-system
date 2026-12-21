import PatientNotificationCenter from '../../../components/PatientNotificationCenter';
export default function UnreadNotifications() { return <PatientNotificationCenter endpoint="/patient/notifications?unread=1" />; }
