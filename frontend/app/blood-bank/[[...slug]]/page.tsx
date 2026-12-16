import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function BloodBankPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="blood-bank" slug={(await params).slug}/>}
