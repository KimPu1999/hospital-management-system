import PortalCollectionPage from '../../components/PortalCollectionPage';
export default function Documents() { return <PortalCollectionPage title="Medical documents" subtitle="Only explicitly released document metadata is shown" endpoint="/patient/health-records/documents" empty="No released medical documents are available." />; }
