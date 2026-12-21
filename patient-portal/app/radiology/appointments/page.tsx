import PortalCollectionPage from '../../../components/PortalCollectionPage';
export default function RadiologyAppointments() { return <PortalCollectionPage title="Imaging appointments" subtitle="Released radiology appointments only." endpoint="/patient/radiology/appointments" empty="No released imaging appointments are available." />; }
