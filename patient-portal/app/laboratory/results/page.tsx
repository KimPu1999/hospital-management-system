import PatientClinicalCollectionPage from '../../../components/PatientClinicalCollectionPage';
export default function LaboratoryResultsPage() { return <PatientClinicalCollectionPage title="Laboratory results" subtitle="Released typed values and source reference information" endpoint="/patient/laboratory/results" empty="No released laboratory results are available." kind="laboratory" />; }
