import PatientClinicalCollectionPage from '../../components/PatientClinicalCollectionPage';
export default function Medications() { return <PatientClinicalCollectionPage title="Medications" subtitle="Current released prescriptions and your separate medication statements" endpoint="/patient/medications/current" empty="No current prescriptions are currently released." kind="medication" />; }
