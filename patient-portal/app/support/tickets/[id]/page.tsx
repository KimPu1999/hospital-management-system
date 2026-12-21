import { SupportTicketDetails } from '../../../../components/PatientSupportPage';
export const dynamic='force-dynamic';
export default async function TicketDetails({params}:{params:Promise<{id:string}>}){const{id}=await params;return <SupportTicketDetails id={id}/>}
