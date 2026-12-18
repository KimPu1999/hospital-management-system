import EnterpriseReadWorkspace from '../../../components/EnterpriseReadWorkspace';
export default async function FinancePage({params}:{params:Promise<{slug?:string[]}>}){return <EnterpriseReadWorkspace domain="finance" slug={(await params).slug}/>}
