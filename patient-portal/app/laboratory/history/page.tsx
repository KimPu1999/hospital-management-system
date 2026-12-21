import PatientClinicalCollectionPage from '../../../components/PatientClinicalCollectionPage';
export default function LaboratoryHistory() { return <PatientClinicalCollectionPage title="Laboratory history" subtitle="Released laboratory results in chronological order" endpoint="/patient/laboratory/history" empty="No released laboratory history is available." kind="laboratory" />; }
