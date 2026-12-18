import EnterpriseReadWorkspace from '../../../components/EnterpriseReadWorkspace';
export default async function BillingPage({params}:{params:Promise<{slug?:string[]}>}){return <EnterpriseReadWorkspace domain="revenue" slug={(await params).slug}/>}
