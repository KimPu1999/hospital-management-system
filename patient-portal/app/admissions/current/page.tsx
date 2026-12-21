import PatientAdmissionCollectionPage from '../../../components/PatientAdmissionCollectionPage';
export default function CurrentAdmission() { return <PatientAdmissionCollectionPage title="Current admission" subtitle="Your active inpatient encounter, when authorized by the hospital." endpoint="/patient/admissions/current" empty="No active admission is available." />; }
