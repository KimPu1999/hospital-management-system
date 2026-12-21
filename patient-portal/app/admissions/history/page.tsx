import PatientAdmissionCollectionPage from '../../../components/PatientAdmissionCollectionPage';
export default function AdmissionHistory() { return <PatientAdmissionCollectionPage title="Admission history" subtitle="Completed and authorized inpatient encounters." endpoint="/patient/admissions/history" empty="No authorized admission history is available." />; }
