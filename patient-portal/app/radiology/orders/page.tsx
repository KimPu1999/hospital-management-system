import PortalCollectionPage from '../../../components/PortalCollectionPage';
export default function RadiologyOrders() { return <PortalCollectionPage title="Imaging orders" subtitle="Signed and explicitly released examination orders." endpoint="/patient/radiology/orders" empty="No released imaging orders are available." />; }
