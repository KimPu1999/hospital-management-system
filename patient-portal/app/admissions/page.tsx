import PatientAdmissionCollectionPage from '../../components/PatientAdmissionCollectionPage';
export default function Admissions() { return <PatientAdmissionCollectionPage title="Hospital admissions" subtitle="Verified admission information from the canonical inpatient service." endpoint="/patient/admissions/history" empty="No authorized admissions are available." />; }
