import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function TransfusionsPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="transfusions" slug={(await params).slug}/>}
