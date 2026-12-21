import PortalCollectionPage from '../../components/PortalCollectionPage';
export default function LaboratoryResults() { return <PortalCollectionPage title="Laboratory results" subtitle="Released results only" endpoint="/patient/laboratory-results" empty="No released laboratory results are available." />; }
