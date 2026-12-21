import PortalCollectionPage from '../../components/PortalCollectionPage';
export default function RadiologyReports() { return <PortalCollectionPage title="Radiology reports" subtitle="Released reports only" endpoint="/patient/health-records/radiology-reports" empty="No released radiology reports are available." />; }
