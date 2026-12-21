import PatientClinicalCollectionPage from '../../../components/PatientClinicalCollectionPage';
export default function LaboratoryOrders() { return <PatientClinicalCollectionPage title="Laboratory orders" subtitle="Released laboratory orders and published tracking status" endpoint="/patient/laboratory/orders" empty="No laboratory orders are currently released." kind="laboratory" />; }
