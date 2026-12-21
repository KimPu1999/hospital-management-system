import PatientClinicalCollectionPage from '../../../components/PatientClinicalCollectionPage';
export default function LaboratoryReports() { return <PatientClinicalCollectionPage title="Laboratory reports" subtitle="Current released diagnostic report versions" endpoint="/patient/laboratory/reports" empty="No released laboratory reports are available." kind="laboratory" />; }
