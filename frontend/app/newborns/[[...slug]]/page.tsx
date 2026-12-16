import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function NewbornsPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="newborns" slug={(await params).slug}/>}
