import PatientAdmissionCollectionPage from '../../../components/PatientAdmissionCollectionPage';
export default function AdmissionOverview() { return <PatientAdmissionCollectionPage title="My hospital stay" subtitle="A read-only view of your authorized inpatient care context." endpoint="/patient/admissions/overview" empty="No active or historical admission is available." />; }
