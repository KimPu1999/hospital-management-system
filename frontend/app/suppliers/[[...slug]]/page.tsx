import SupplyChainWorkspace from '../../../components/SupplyChainWorkspace';
export default async function SuppliersPage({params}:{params:Promise<{slug?:string[]}>}){return <SupplyChainWorkspace kind="suppliers" slug={(await params).slug}/>}
