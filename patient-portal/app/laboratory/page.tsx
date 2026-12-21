import PatientClinicalCollectionPage from '../../components/PatientClinicalCollectionPage';
export default function Laboratory() { return <PatientClinicalCollectionPage title="Laboratory" subtitle="Orders, results and reports published by the hospital laboratory" endpoint="/patient/laboratory/reports" empty="No laboratory reports are currently released." kind="laboratory" />; }
