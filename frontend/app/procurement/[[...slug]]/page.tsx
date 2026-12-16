import SupplyChainWorkspace from '../../../components/SupplyChainWorkspace';
export default async function ProcurementPage({params}:{params:Promise<{slug?:string[]}>}){return <SupplyChainWorkspace kind="procurement" slug={(await params).slug}/>}
