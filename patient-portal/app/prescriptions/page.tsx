import PatientClinicalCollectionPage from '../../components/PatientClinicalCollectionPage';
export default function Prescriptions(){return <PatientClinicalCollectionPage title="Prescriptions" subtitle="Read-only prescriptions released for your verified patient context" endpoint="/patient/prescriptions" empty="No prescriptions are currently released." kind="medication"/>}
