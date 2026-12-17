
<script setup>
    // Importaciones existentes sin cambios
    import AppLayout from "@/Layouts/Vristo/AppLayout.vue";
    import { Link, useForm, router } from '@inertiajs/vue3';
    import Navigation from '@/Components/vristo/layout/Navigation.vue';
    import { ref, onMounted, computed, watch } from 'vue';
    import axios from 'axios';
    import { TransitionRoot, TransitionChild, Dialog, DialogPanel, DialogOverlay } from '@headlessui/vue';
    import flatPickr from 'vue-flatpickr-component';
    import 'flatpickr/dist/flatpickr.css';
    import { Spanish } from "flatpickr/dist/l10n/es.js"
    import Swal2 from 'sweetalert2';
    import PrimaryButton from '@/Components/PrimaryButton.vue';
    import SecondaryButton from '@/Components/SecondaryButton.vue';
    import SpinnerLoading from '@/Components/SpinnerLoading.vue';
    import IconClipboardText from '@/Components/vristo/icon/icon-clipboard-text.vue';
    import IconTrashLines from '@/Components/vristo/icon/icon-trash-lines.vue';
    import IconSquareRotated from '@/Components/vristo/icon/icon-square-rotated.vue';
    import IconPlus from '@/Components/vristo/icon/icon-plus.vue';
    import IconMenu from '@/Components/vristo/icon/icon-menu.vue';
    import IconUserPlus from '@/Components/vristo/icon/icon-user-plus.vue';
    import IconHorizontalDots from '@/Components/vristo/icon/icon-horizontal-dots.vue';
    import IconPencilPaper from '@/Components/vristo/icon/icon-pencil-paper.vue';
    import IconX from '@/Components/vristo/icon/icon-x.vue';
    import InputError from '@/Components/InputError.vue';
    import ModalLargeXX from "@/Components/ModalLargeXX.vue";
    import ModalLargeX from "@/Components/ModalLargeX.vue";
    import ModalLarge from "@/Components/ModalLarge.vue";
    import InputLabel from "@/Components/InputLabel.vue";
    import TextInput from "@/Components/TextInput.vue";



    // Props y variables existentes
    const props = defineProps({
        course: {
            type: Object,
            default: () => ({}),
        }
    });

    const dataModules = ref([]);
    const dataThemes = ref([]);
    const dataContents = ref([]);
    const selectedTab = ref('');
    const isShowTaskMenu = ref(false);
    const displayThemeModal = ref(false);
    const displayModuleModal = ref(false);
    const viewTaskModal = ref(false);
    const displayModuleExamModal = ref(false);
    const displayMockExamModal = ref(false);

    // Variables computadas para estadísticas
    const selectedModule = computed(() => {
        return dataModules.value.find(m => m.id === selectedTab.value);
    });

    const totalThemes = computed(() => {
        return dataModules.value.reduce((total, module) => {
            return total + (module.themes?.length || 0);
        }, 0);
    });

    const totalContents = computed(() => {
        return dataModules.value.reduce((total, module) => {
            return total + module.themes?.reduce((themeTotal, theme) => {
                return themeTotal + (theme.contents?.length || 0);
            }, 0) || 0;
        }, 0);
    });


    const getContentTypeColor = (type) => {
        const colors = {
            '0': 'text-blue-500',
            '1': 'text-green-500',
            '2': 'text-purple-500',
            '3': 'text-orange-500',
            '4': 'text-red-500'
        };
        return colors[type] || 'text-gray-500';
    };

    // Forms con toda la funcionalidad original
    const contentForm = useForm({
        theme_key: null,
        theme_name: null,
        theme_id: null,
        id: null,
        position: null,
        description: null,
        content: null,
        is_file: 1
    });

    const themeForm = useForm({
        module_index: null,
        module_name: null,
        module_id: null,
        id: null,
        position: null,
        description: null,
    });

    const moduleForm = useForm({
        course_name: null,
        course_id: null,
        id: null,
        position: null,
        description: null,
        allow_certificate_download: false,
        certificate_description: '',
        certificate_title: '',
    });

    const moduleExamForm = useForm({
        id: null,
        course_id: null,
        module_id: null,
        module_description: null,
        description: null,
        date_start: null,
        date_end: null,
        duration_minutes: null,
        answer_key_pdf: null,
        status: 1,
        attempts: 1,
        file_resolved_name: null,
        is_mock: false
    });

    const baseUrl = assetUrl;

    const getPath = (path) => {
        return baseUrl + 'storage/'+ path;
    }

    onMounted(() => {
        dataModules.value = props.course.modules;
        moduleForm.course_name = props.course.description;
        moduleForm.course_id = props.course.id;
    });

    watch(
        () => props.course.modules,
        (newModules) => {
            dataModules.value = newModules;
        },
        { deep: true } // Importante para detectar cambios dentro del array
    );

    const themesChanged = (module = null, index = null) => {
        themeForm.module_id = module.id;
        themeForm.module_name = module.description;
        themeForm.module_index = index;

        if(module.themes){
            dataThemes.value = module.themes;
        }else{
            dataThemes.value = [];
        }

        isShowTaskMenu.value = false;
        selectedTab.value = module.id;
    };

    const newHeight = ref(280);

    const modifiedContent = (content) => {
        // Copia el contenido original
        let modifiedContent = content;

        // Realiza la sustitución de la altura con un valor dinámico
        modifiedContent = modifiedContent.replace(/height="\d+"/g, `height="${newHeight.value}"`);
        modifiedContent = modifiedContent.replace(/width="\d+"/g, `width="100%"`);
        return modifiedContent;
    };


    const btnThemeLoading = ref(false);
    const btnContentLoading = ref(false);
    const btnModuleLoading = ref(false);

    // Funciones para la gestión de módulos


    const openModalModule = (module = null) => {
        if (module) {
            moduleForm.id = module.id;
            moduleForm.description = module.description;
            moduleForm.position = module.position;
            moduleForm.allow_certificate_download = module.allow_certificate_download ? true : false;
            moduleForm.certificate_description = module.certificate_description || '';
            moduleForm.certificate_title = module.certificate_title || '';
        }

        moduleForm.course_name = props.course.description;
        moduleForm.course_id = props.course.id;

        displayModuleModal.value = true;
    };



    const closeModalModule = () => {
        displayModuleModal.value = false;
        moduleForm.reset();
    };

    // Funciones para gestión de exámenes por módulo
    const openModalModuleExam = (module = null) => {

        if (!module) {
            Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                icon: 'warning',
                title: 'Advertencia',
                text: 'Debes seleccionar un módulo primero'
            }));
            return;
        }

        moduleExamForm.reset();
        moduleExamForm.course_id = props.course.id;
        moduleExamForm.module_id = module.id;
        moduleExamForm.module_description = module.description;

        // Si ya existe un examen para este módulo, cargar los datos

        if (module.exam) {
            moduleExamForm.id = module.exam.id;
            moduleExamForm.description = module.exam.description;
            moduleExamForm.date_start = module.exam.date_start;
            moduleExamForm.date_end = module.exam.date_end;
            moduleExamForm.duration_minutes = module.exam.duration_minutes;
            moduleExamForm.answer_key_pdf = module.exam.answer_key_pdf;
            moduleExamForm.status = module.exam.status;
            moduleExamForm.attempts = module.exam.attempts;
            moduleExamForm.file_resolved_name = module.exam.file_resolved_name;
        } else {
            // Resetear los controles de duración cuando es nuevo
            durationHours.value = 0;
            durationMinutes.value = 0;
            moduleExamForm.status = 0;
        }

        displayModuleExamModal.value = true;
    };

    const closeModalModuleExam = () => {
        displayModuleExamModal.value = false;
        moduleExamForm.reset();
    };

    // Funciones para gestión de simulacros por módulo
    const openModalModuleMockExam = (module = null) => {

        if (!module) {
            Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                icon: 'warning',
                title: 'Advertencia',
                text: 'Debes seleccionar un módulo primero'
            }));
            return;
        }

        moduleExamForm.reset();
        moduleExamForm.course_id = props.course.id;
        moduleExamForm.module_id = module.id;
        moduleExamForm.module_description = module.description;
        moduleExamForm.is_mock = true;

        // Si ya existe un simulacro para este módulo, cargar los datos
        if (module.mock_exam) {
            moduleExamForm.id = module.mock_exam.id;
            moduleExamForm.description = module.mock_exam.description;
            moduleExamForm.date_start = module.mock_exam.date_start;
            moduleExamForm.date_end = module.mock_exam.date_end;
            moduleExamForm.duration_minutes = module.mock_exam.duration_minutes;
            moduleExamForm.answer_key_pdf = module.mock_exam.answer_key_pdf;
            moduleExamForm.status = module.mock_exam.status;
            moduleExamForm.attempts = module.mock_exam.attempts;
            moduleExamForm.file_resolved_name = module.mock_exam.file_resolved_name;
        } else {
            // Resetear los controles de duración cuando es nuevo
            durationHours.value = 0;
            durationMinutes.value = 0;
            moduleExamForm.status = 0;
        }

        displayMockExamModal.value = true;
    };

    const closeModalMockExam = () => {
        displayMockExamModal.value = false;
        moduleExamForm.reset();
    };

    const saveMockExam = () => {
        // Asegurar que la duración esté en minutos enteros antes de enviar
        updateDurationMinutes();

        // Si no hay duración, mostrar advertencia
        if (!moduleExamForm.duration_minutes || moduleExamForm.duration_minutes <= 0) {
            Swal2.fire({
                title: 'Advertencia',
                text: 'Por favor, establece una duración válida para el simulacro',
                icon: 'warning',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
            return;
        }

        moduleExamForm.post(route('aca_course_module_exam_update_create'), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                closeModalMockExam();
                Swal2.fire({
                    title: '¡Enhorabuena!',
                    text: 'Simulacro registrado correctamente',
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
            },
        })
    };

    const saveModuleExam = () => {
        // Asegurar que la duración esté en minutos enteros antes de enviar
        updateDurationMinutes();

        // Si no hay duración, mostrar advertencia
        if (!moduleExamForm.duration_minutes || moduleExamForm.duration_minutes <= 0) {
            Swal2.fire({
                title: 'Advertencia',
                text: 'Por favor, establece una duración válida para el examen',
                icon: 'warning',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
            return;
        }

        moduleExamForm.is_mock = false;

        moduleExamForm.post(route('aca_course_module_exam_update_create'), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                closeModalModuleExam();
                Swal2.fire({
                    title: '¡Enhorabuena!',
                    text: 'Se registro correctamente',
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
            },
        })
    };

    const replaceModuleById = (id, newItem = null) => {
        const index = dataModules.value.findIndex(item => item.id === id);
        console.log(index);
        if (index !== -1) {
            if(newItem){
                dataModules.value.splice(index, 1, newItem);
            }else{
                dataModules.value.splice(index,1);
            }
        }
    }

    const saveModule = () => {
        btnModuleLoading.value = true;

        let urrl = route('aca_courses_module_store');
        let metthod = 'POST';

        if(moduleForm.id){
            urrl = route('aca_courses_module_update', moduleForm.id);
            metthod = 'PUT';
        }

        axios({method: metthod, url: urrl, data: moduleForm}).then((response) => {
            let newContent = response.data.module;
            return newContent;
        }).then((result) => {
            if(moduleForm.id){
                replaceModuleById(moduleForm.id, result)
            }else{
                dataModules.value.push(result);
            }
            moduleForm.reset(
                'id',
                'position',
                'description',
            );
            setTimeout(() => {
                btnModuleLoading.value = false;
            });
            Swal2.fire({
                title: 'Enhorabuena',
                text: 'Se registro correctamente',
                icon: 'success',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
        }).catch(function (error) {
            if (error.response.status === 422) {
                // Obtén los errores del objeto de respuesta JSON
                const errors = error.response.data.errors;

                for (let field in errors) {
                    moduleForm.setError(field, errors[field][0]);
                }
            }
            btnModuleLoading.value = false;
            //displayModuleModal.value = false;
        });
    };

    const deleteModule = (id) => {
        Swal2.fire({
            title: '¿Estas seguro?',
            text: "¡No podrás revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '¡Sí, Eliminar!',
            cancelButtonText: 'Cancelar',
            showLoaderOnConfirm: true,
            padding: '2em',
            customClass: 'sweet-alerts',
            preConfirm: () => {
                return axios.delete(route('aca_courses_module_destroy', id)).then((res) => {
                    if (!res.data.success) {
                        Swal2.showValidationMessage(res.data.message)
                    }
                    return res
                });
            },
            allowOutsideClick: () => !Swal2.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                // Swal2.fire({
                //     title: 'Enhorabuena',
                //     text: 'Se Eliminó correctamente d',
                //     icon: 'success',
                //     padding: '2em',
                //     customClass: 'sweet-alerts',
                // });
                router.visit(route('aca_courses_module_panel', props.course.id), {
                    method: 'get',
                    replace: true, // Usa true para no llenar el historial si solo refrescas datos
                    preserveState: true, // ¡CRUCIAL! Mantiene el estado de tus inputs y componentes
                    preserveScroll: true, // Evita que la página salte arriba
                    only: ['course'], // Solo pide al servidor el objeto 'course'
                });
            }
        });
    }

    const openModalTheme = (data = null) => {

        if (!selectedModule.value) {
            Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                icon: 'warning',
                title: 'Advertencia',
                text: 'Debes seleccionar un módulo primero'
            }));
            return;
        }

        themeForm.reset();
        themeForm.module_id = selectedModule.value.id;
        themeForm.module_name = selectedModule.value.description;

        if(data){
            themeForm.id = data.id;
            themeForm.position = data.position;
            themeForm.description = data.description;

        }
        displayThemeModal.value = true;
    };

    const closeModalTheme = () => {
        displayThemeModal.value = false;
    }



    const viewContents = (theme = null, key = null) => {
        contentForm.theme_key = key;
        contentForm.theme_name = theme.description;
        contentForm.theme_id = theme.id;

        if(theme.contents){
            dataContents.value = theme.contents;
        }else{
            dataContents.value = [];
        }

        setTimeout(() => {
            viewTaskModal.value = true;
        });

    };

    const closeModalContents = () => {
        contentForm.reset()
        viewTaskModal.value = false;
    };
    ////modulos crud
    const displayModalDocents = ref(false);
    const dataModalModule = ref({});
    const formModuleTeacher = ref({
        module_id: null,
        teacher_id: null,
        processing: false
    });
    const showModalDocents = (module) => {
        console.log(module);
        formModuleTeacher.value.teacher_id = module.teacher_id;
        dataModalModule.value = module;
        formModuleTeacher.value.module_id = module.id
        displayModalDocents.value = true;
    }

        const closeModalDocents = () => {
        displayModalDocents.value = false;
    }

    const saveModuleTeacher = () => {
        formModuleTeacher.value.processing = true;

        axios({
            method: 'POST',
            url: route('aca_courses_module_teacher_update'),
            data: formModuleTeacher.value
        }).then(() => {
            Swal2.fire({
                title: 'Enhorabuena',
                text: 'Se agrego al docente correctamente',
                icon: 'success',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
        }).catch(function (error) {
            console.log(error);
        }).finally(() => {
            formModuleTeacher.value.processing = false;
        });

    }

    const toggleTeacher = (teacherId, event) => {
        formModuleTeacher.value.teacher_id = event.target.checked ? teacherId : null;
    };

    /////temas

    const replaceItemById = (id, newItem = null) => {
        const index = dataThemes.value.findIndex(item => item.id === id);
        if (index !== -1) {
            if(newItem){
                dataThemes.value.splice(index, 1, newItem);
            }else{
                dataThemes.value.splice(index,1);
            }
        }
    }
    const saveTheme = () => {

        btnThemeLoading.value = true;

        let urrl = route('aca_courses_module_themes_store');
        let metthod = 'POST';

        if(themeForm.id){
            urrl = route('aca_courses_module_themes_update',themeForm.id);
            metthod = 'PUT';
        }

        axios({method: metthod, url: urrl, data: themeForm}).then((response) => {
            let newContent = response.data.theme;
            return newContent;
        }).then((result) => {
            if(themeForm.id){
                replaceItemById(themeForm.id,result)
            }else{
                dataThemes.value.push(result);
            }
            themeForm.reset(
                'id',
                'position',
                'description',
            );
            setTimeout(() => {
                btnThemeLoading.value = false;
                displayThemeModal.value = false;
            });
        }).catch(function (error) {
            if (error.response?.status === 422) {
                // Obtén los errores del objeto de respuesta JSON
                const errors = error.response.data.errors;

                for (let field in errors) {
                    themeForm.setError(field, errors[field][0]);
                }
            }
            themeForm.progress = false;
            btnThemeLoading.value = false;
        });
    }

    const deleteTheme = (id) => {
        Swal2.fire({
            title: '¿Estas seguro?',
            text: "¡No podrás revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '¡Sí, Eliminar!',
            cancelButtonText: 'Cancelar',
            showLoaderOnConfirm: true,
            padding: '2em',
            customClass: 'sweet-alerts',
            backdrop: true,
            preConfirm: () => {
                return axios.delete(route('aca_courses_module_themes_destroy', id)).then((res) => {
                    if (!res.data.success) {
                        Swal2.showValidationMessage(res.data.message)
                    }
                    return res
                });
            },
            allowOutsideClick: () => !Swal2.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal2.fire({
                    title: 'Enhorabuena',
                    text: 'Se Eliminó correctamente',
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                replaceItemById(id);
            }
        });
    }

    ////contenido

    const saveContent = () => {
        btnContentLoading.value = true;
        axios.post(route('aca_courses_module_themes_content_store'), contentForm,{
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        }).then((response) => {
            if(response.data.success){
                let newContent = response.data.content;
                return newContent;
            }else{
                contentForm.setError('content', response.data.errorPdf);
                throw new Error('Error en el contenido PDF');
            }
        }).then((result) => {
            dataContents.value.push(result);

            dataThemes.value[contentForm.theme_key].contents = dataContents.value;

            contentForm.reset(
                'id',
                'position',
                'description',
                'content',
                'is_file'
            );

            Swal2.fire({
                title: 'Enhorabuena',
                text: 'Se agrego el contenido correctamente',
                icon: 'success',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
            setTimeout(() => {
                btnContentLoading.value = false;
            });
        }).catch(error => {
            let validationErrors = error.response.data.errors;
            if (validationErrors && validationErrors.content) {
                const contentErrors = validationErrors.content;

                for (let i = 0; i < contentErrors.length; i++) {
                    contentForm.setError('content', contentErrors[i]);
                }
            }
            if (validationErrors && validationErrors.description) {
                const descriptionErrors = validationErrors.description;

                for (let i = 0; i < descriptionErrors.length; i++) {
                    contentForm.setError('description', descriptionErrors[i]);
                }
            }
            if (validationErrors && validationErrors.position) {
                const positionErrors = validationErrors.position;

                for (let i = 0; i < positionErrors.length; i++) {
                    contentForm.setError('position', positionErrors[i]);
                }
            }
            btnContentLoading.value = false;
        }).finally(() => {
            btnContentLoading.value = false;
        });
    }

    const deleteContent = (id, index) => {
        Swal2.fire({
            title: '¿Estas seguro?',
            text: "¡No podrás revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '¡Sí, Eliminar!',
            cancelButtonText: 'Cancelar',
            showLoaderOnConfirm: true,
            padding: '2em',
            customClass: 'sweet-alerts',
            backdrop: true,
            preConfirm: () => {
                return axios.delete(route('aca_courses_module_themes_content_destroy', id)).then((res) => {
                    if (!res.data.success) {
                        Swal2.showValidationMessage(res.data.message)
                    }
                    return res
                });
            },
            allowOutsideClick: () => !Swal2.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal2.fire({
                    title: 'Enhorabuena',
                    text: 'Se Eliminó correctamente',
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                dataContents.value.splice(index,1);
            }
        });

    }

    //////////examen//////
    const formQuestion = useForm({
        id: null,
        exam_id: null,
        description: null,
        scord: 1,
        type: 'Escribir',
    });

    const displayModelConfigExam = ref(false);

    const formExam = useForm({
        id: null,
        content_id: null,
        description: null,
        date_start: null,
        date_end: null,
        status: 1,
    });

    const formAnswer = useForm({
        id: null,
        question_id: null,
        description: null,
        correct: 0,
        score: 0,
        type_answers: null,
        question_score: 1,
    });

    const dateTime = ref({
        enableTime: true,
        dateFormat: 'Y-m-d H:i',
        locale: Spanish,
    });

    const questions = ref([]);

    const opemModalConfigExam = (conte) => {

        formExam.content_id = conte.id;
        formExam.id = conte.exam ? conte.exam.id : null;
        formExam.status = conte.exam ? conte.exam.status : true;
        formExam.description = conte.exam ? conte.exam.description : conte.description;
        formExam.date_start = conte.exam ? conte.exam.date_start : null;
        formExam.date_end = conte.exam ? conte.exam.date_end : null;
        formQuestion.exam_id = conte.exam ? conte.exam.id : null;

        if(conte.exam && conte.exam.questions){
            questions.value = conte.exam.questions;
        }
        displayModelConfigExam.value = true;
        isOverlayVisible.value = true;
    }

    const closeModalConfigExam = () => {
        displayModelConfigExam.value = false;
    }

    const saveExam = () => {
        formExam.processing = true;
        axios({
            method: 'POST',
            url: route('aca_course_exam_store'),
            data: formExam
        }).then((result)=> {
            Swal2.fire({
                title: result.data.title,
                text: result.data.message,
                icon: 'success',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
            formExam.id = result.data.idExam;
            formQuestion.exam_id = result.data.idExam;
        }).catch(function (error) {
            console.log(error);
        }).finally(() => {
            formExam.processing = false;
            refreshDatos();
        });
    }
    const saveQuestion = () => {
        if(formExam.id){
            formQuestion.processing = true;
            axios({
                method: 'POST',
                url: route('aca_course_exam_question_store'),
                data: formQuestion
            }).then((result)=> {
                Swal2.fire({
                    title: result.data.title,
                    text: result.data.message,
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                if(formQuestion.id){
                    const exam = questions.value.find(e => e.id === formQuestion.id)
                    if (exam) {
                        exam.description = result.data.question.description;
                        exam.score = result.data.question.score;
                        exam.type_answers = result.data.question.type_answers;
                    }
                }else{
                    questions.value.push(result.data.question);
                }

                formQuestion.id = null;
                formQuestion.description = null;
                formQuestion.scord = 1;
                formQuestion.type= 'Escribir';

            }).catch(function (error) {
                //console.log(error);
            }).finally(() => {
                formQuestion.processing = false;
                refreshDatos();
            });
        }else{
            showMessage('No existe examen para continuar')
        }
    }

    const canselEditQuestion = () => {
        formQuestion.id = null;
        formQuestion.description = null;
        formQuestion.scord = 1;
        formQuestion.type = 'Escribir';
        isOverlayVisible.value = true
    }

    const editQuestion = (item) => {
        formQuestion.id = item.id;
        formQuestion.description = item.description;
        formQuestion.scord = item.score;
        formQuestion.type = item.type_answers;
    }

    const deleteQuestion = (id) => {
        Swal2.fire({
            title: '¿Estas seguro?',
            text: "¡No podrás revertir esto!",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '¡Sí, Eliminar!',
            cancelButtonText: 'Cancelar',
            showLoaderOnConfirm: true,
            padding: '2em',
            customClass: 'sweet-alerts',
            backdrop: true,
            preConfirm: () => {
                return axios.delete(route('aca_course_exam_question_destroy', id)).then((res) => {
                    if (!res.data.success) {
                        Swal2.showValidationMessage(res.data.message)
                    }
                    return res
                });
            },
            allowOutsideClick: () => !Swal2.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal2.fire({
                    title: 'Enhorabuena',
                    text: 'Se Eliminó correctamente',
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                const index = questions.value.findIndex(e => e.id === id)
                if (index !== -1) {
                    questions.value.splice(index, 1)
                }
            }
        });
    }

    const answersData = ref([]);
    const answersActive = ref(null);
    const isOverlayVisible = ref(true);

    const configAnswer = (item) => {
        answersData.value = item.answers ?? [];
        isOverlayVisible.value = false;
        answersActive.value = item.id;
        formAnswer.question_id = item.id;
        formAnswer.type_answers = item.type_answers;
        formAnswer.question_score = item.score;
    }

    const saveAnswer = () => {
        if(formAnswer.question_id){
            if (formAnswer.correct && (formAnswer.type_answers === 'Alternativas' || formAnswer.type_answers === 'Varias respuestas')) {
                if (formAnswer.type_answers === 'Alternativas') {
                    if (Number(formAnswer.score) > Number(formAnswer.question_score)) {
                        Swal2.fire(Swal2.fire({ customClass: 'sweet-alerts',  title: 'Error', text: `El puntaje de la respuesta (${formAnswer.score}) no puede superar los ${formAnswer.question_score} pts de la pregunta`, icon: 'error', padding: '2em' }));
                        return;
                    }
                } else {
                    const existingCorrectSum = (answersData.value || [])
                        .filter(a => a.correct && (!formAnswer.id || a.id !== formAnswer.id))
                        .reduce((sum, a) => sum + Number(a.score || 0), 0);
                    const totalCorrectScore = existingCorrectSum + Number(formAnswer.score);
                    if (totalCorrectScore > Number(formAnswer.question_score)) {
                        Swal2.fire(Swal2.fire({ customClass: 'sweet-alerts',  title: 'Error', text: `La suma de puntajes de respuestas correctas (${totalCorrectScore}) excede los ${formAnswer.question_score} pts de la pregunta`, icon: 'error', padding: '2em' }));
                        return;
                    }
                }
            }
            formAnswer.processing = true;
            axios({
                method: 'POST',
                url: route('aca_course_exam_answer_store'),
                data: formAnswer
            }).then((result)=> {
                Swal2.fire({
                    title: result.data.title,
                    text: result.data.message,
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                if(formAnswer.id){
                    const xanswer = answersData.value.find(e => e.id === formAnswer.id)
                    if (xanswer) {
                        xanswer.description = result.data.answer.description;
                        xanswer.score = result.data.answer.score;
                        xanswer.correct = result.data.answer.correct;
                    }
                }else{
                    answersData.value.push(result.data.answer);
                }

                formAnswer.id = null;
                formAnswer.description = null;
                formAnswer.score = 1;
                formAnswer.correct = 0;

            }).catch(function (error) {
                //console.log(error);
            }).finally(() => {
                formAnswer.processing = false;
                refreshDatos();
            });
        }else{
            showMessage('No existe examen para continuar', 'error')
        }
    }

    const editAnswer = (item) => {
        formAnswer.id = item.id;
        formAnswer.description = item.description;
        formAnswer.score = item.score;
        formAnswer.correct = item.correct;
    }

    const deleteAnswer = (id) => {
        Swal2.fire({
            title: '¿Estas seguro?',
            text: "¡No podrás revertir esto!",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '¡Sí, Eliminar!',
            cancelButtonText: 'Cancelar',
            showLoaderOnConfirm: true,
            padding: '2em',
            customClass: 'sweet-alerts',
            backdrop: true,
            preConfirm: () => {
                return axios.delete(route('aca_course_exam_answer_destroy', id)).then((res) => {
                    if (!res.data.success) {
                        Swal2.showValidationMessage(res.data.message)
                    }
                    return res
                });
            },
            allowOutsideClick: () => !Swal2.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal2.fire({
                    title: 'Enhorabuena',
                    text: 'Se Eliminó correctamente',
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                const index = answersData.value.findIndex(e => e.id === id)
                if (index !== -1) {
                    answersData.value.splice(index, 1)
                }
            }
        });
    }

    const canselEditAnswer = () => {
        formAnswer.id = null;
        formAnswer.description = null;
        formAnswer.score = 1;
        formAnswer.correct = 0;
    }

    const showMessage = (msg = '', type = 'success') => {
        const toast = Swal2.mixin({
            toast: true,
            position: 'top',
            showConfirmButton: false,
            timer: 3000,
            customClass: { container: 'toast' },
        });
        toast.fire({
            icon: type,
            title: msg,
            padding: '10px 20px',
        });
    };

    // Variables para el control de duración
    const durationHours = ref(0);
    const durationMinutes = ref(0);

    // Actualizar duración en minutos basado en horas y minutos seleccionados
    const updateDurationMinutes = () => {
        const totalMinutes = (durationHours.value * 60) + durationMinutes.value;
        moduleExamForm.duration_minutes = totalMinutes > 0 ? totalMinutes : null;
    };

    // Formatear minutos a formato legible
    const formatDuration = (minutes) => {
        if (!minutes) return '0 min';

        const hours = Math.floor(minutes / 60);
        const mins = minutes % 60;

        if (hours === 0) {
            return `${mins} min`;
        } else if (mins === 0) {
            return `${hours} hora${hours > 1 ? 's' : ''}`;
        } else {
            return `${hours} hora${hours > 1 ? 's' : ''} ${mins} min`;
        }
    };

    // Observar cambios en duration_minutes para actualizar los selects
    watch(() => moduleExamForm.duration_minutes, (newValue) => {
        if (newValue) {
            durationHours.value = Math.floor(newValue / 60);
            durationMinutes.value = newValue % 60;
        } else {
            durationHours.value = 0;
            durationMinutes.value = 0;
        }
    });

    const refreshDatos = () => {
        router.visit(route('aca_courses_module_panel', props.course.id), {
            method: 'get',
            replace: true,
            preserveState: true,
            preserveScroll: true,
            only: ['course'],
        });
    }

    const totalContentsInModule = (themes) => {
        if (!themes || !Array.isArray(themes)) return 0;
        return themes.reduce((acc, theme) => acc + (theme.contents?.length || 0), 0);
    };

    // ============ MODALES DE VISUALIZACIÓN DE CONTENIDO ============

    const displayVideoPreviewModal = ref(false);
    const displayVideoconferenceModal = ref(false);
    const selectedContent = ref(null);

    const openContentPreview = (content) => {
        selectedContent.value = content;

        if (content.is_file == '0') {
            displayVideoPreviewModal.value = true;
        } else if (content.is_file == '3') {
            generateAttendanceLink();
            displayVideoconferenceModal.value = true;
        }
    };

    const closeVideoPreviewModal = () => {
        displayVideoPreviewModal.value = false;
        selectedContent.value = null;
    };

    const closeVideoconferenceModal = () => {
        displayVideoconferenceModal.value = false;
        selectedContent.value = null;
    };

    // ============ VIDEOCONFERENCIA - ENLACE DE ASISTENCIA ============

    const videoconferenceForm = useForm({
        content_id: null,
        course_id: null,
        link_code: null,
        verification_code: null,
        validity_minutes: 30,
    });

    const linkExpiresAt = ref(null);
    const isGeneratingLink = ref(false);
    const linkCopied = ref(false);

    const validityOptions = [
        { value: 30, label: '30 minutos' },
        { value: 60, label: '1 hora' },
        { value: 90, label: '1 hora y media' },
        { value: 120, label: '2 horas' },
        { value: 180, label: '3 horas' },
        { value: 240, label: '4 horas' },
        { value: 300, label: '5 horas' }
    ];

    const generateAttendanceLink = async () => {
        isGeneratingLink.value = true;
        const randomCode = Math.floor(Math.random() * 900000000) + 100000000;

        videoconferenceForm.content_id = selectedContent.value?.id;
        videoconferenceForm.course_id = props.course?.id;
        videoconferenceForm.link_code = randomCode;
        videoconferenceForm.verification_code = videoconferenceForm.verification_code || null;

        try {
            await axios.post(route('aca_attendance_link_store'), {
                content_id: videoconferenceForm.content_id,
                course_id: videoconferenceForm.course_id,
                link_code: videoconferenceForm.link_code,
                verification_code: videoconferenceForm.verification_code,
                validity_minutes: videoconferenceForm.validity_minutes,
            });

            linkExpiresAt.value = Date.now() + (videoconferenceForm.validity_minutes * 60 * 1000);
            linkCopied.value = false;
        } catch (error) {
            console.error('Error al generar enlace:', error);
        } finally {
            isGeneratingLink.value = false;
        }
    };

    const getAttendanceUrl = () => {
        if (!videoconferenceForm.link_code) return '';
        return `${baseUrl}asistencia/registrar/clase?code=${videoconferenceForm.link_code}`;
    };

    const copyToClipboard = async () => {
        try {
            await navigator.clipboard.writeText(getAttendanceUrl());
            linkCopied.value = true;
            setTimeout(() => {
                linkCopied.value = false;
            }, 2000);
        } catch (err) {
            console.error('Error al copiar:', err);
        }
    };

    const getRemainingTime = () => {
        if (!linkExpiresAt.value) return null;
        const remaining = linkExpiresAt.value - Date.now();
        if (remaining <= 0) return 'expirado';
        const minutes = Math.floor(remaining / 60000);
        const seconds = Math.floor((remaining % 60000) / 1000);
        return `${minutes} min ${seconds} seg`;
    };

    const isLinkExpired = () => {
        if (!linkExpiresAt.value) return true;
        return linkExpiresAt.value - Date.now() <= 0;
    };

    // ============ HELPERS DE DISEÑO PARA CONTENIDOS ============

    const getContentTypeName = (type) => {
        const types = {
            '0': 'Video',
            '1': 'Link',
            '2': 'PDF',
            '3': 'Videollamada',
            '4': 'Examen',
            '5': 'Webinar',
            '6': 'Texto'
        };
        return types[type] || 'Archivo';
    };

    const getContentTypeClasses = (type) => {
        const classes = {
            '0': { bg: 'bg-blue-50 dark:bg-blue-900/20', text: 'text-blue-600 dark:text-blue-400', border: 'border-blue-200 dark:border-blue-700', badge: 'bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300' },
            '1': { bg: 'bg-green-50 dark:bg-green-900/20', text: 'text-green-600 dark:text-green-400', border: 'border-green-200 dark:border-green-700', badge: 'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300' },
            '2': { bg: 'bg-purple-50 dark:bg-purple-900/20', text: 'text-purple-600 dark:text-purple-400', border: 'border-purple-200 dark:border-purple-700', badge: 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300' },
            '3': { bg: 'bg-orange-50 dark:bg-orange-900/20', text: 'text-orange-600 dark:text-orange-400', border: 'border-orange-200 dark:border-orange-700', badge: 'bg-orange-100 dark:bg-orange-900/40 text-orange-700 dark:text-orange-300' },
            '4': { bg: 'bg-red-50 dark:bg-red-900/20', text: 'text-red-600 dark:text-red-400', border: 'border-red-200 dark:border-red-700', badge: 'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300' },
            '5': { bg: 'bg-teal-50 dark:bg-teal-900/20', text: 'text-teal-600 dark:text-teal-400', border: 'border-teal-200 dark:border-teal-700', badge: 'bg-teal-100 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300' },
            '6': { bg: 'bg-indigo-50 dark:bg-indigo-900/20', text: 'text-indigo-600 dark:text-indigo-400', border: 'border-indigo-200 dark:border-indigo-700', badge: 'bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300' }
        };
        return classes[type] || classes['0'];
    };

    const isContentClickable = (type) => {
        return type == '0' || type == '3' || type == '5';
    };

        const handleFileChangeContent = (event) => {
        const file = event.target.files[0];
        const allowedTypes = [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-excel'
        ];

        if (file && allowedTypes.includes(file.type)) {
            contentForm.content = file;
            contentForm.clearErrors();
        } else {
            contentForm.setError({
                content: 'Solo se permiten archivos PDF o Excel.',
            });
            event.target.value = null; // Resetea el campo de entrada si el archivo no es válido
        }
    }
</script>

<template>
    <AppLayout title="Gestión de Módulos">
        <Navigation :routeModule="route('aca_dashboard')" :titleModule="'Académico'"
            :data="[
                {
                    route: route('aca_courses_list'),
                    title: 'Cursos',
                    children: [
                        {route: route('aca_enrolledstudents_list', course.id), title: 'Alumnos', permissions: 'aca_cursos_listado_estudiantes'},
                        {route: route('aca_courses_information', course.id), title: 'Información'},
                        {route: route('aca_courses_edit', course.id), title: 'Editar'}
                    ],
                },
                {route: route('aca_courses_edit', course.id), title: course.description},
                {title: 'Modulos'}
            ]"
        />
        <div class="pt-5 space-y-8 relative">
            <!-- Header Moderno del Curso -->
            <div class="bg-gradient-to-r from-blue-100 via-indigo-100 to-purple-100 dark:from-gray-800 dark:to-gray-700 rounded-lg text-blue-900 dark:text-blue-100 shadow-md">
                <div class="container mx-auto px-6 py-8">
                    <!-- Información Principal del Curso -->
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-3xl font-bold mb-2 dark:text-white">{{ course.description }}</h1>
                            <p class="text-blue-600 dark:text-blue-300 text-lg">Organiza y gestiona el contenido educativo del curso</p>
                        </div>

                        <!-- Estadísticas del Curso -->
                        <div class="flex gap-4">
                            <div class="bg-white/20 dark:bg-gray-900/30 backdrop-blur-sm rounded-xl p-4 text-center border dark:border-gray-600">
                                <div class="text-2xl font-bold dark:text-white">{{ dataModules.length }}</div>
                                <div class="text-sm text-blue-600 dark:text-blue-300">Módulos</div>
                            </div>
                            <div class="bg-white/20 dark:bg-gray-900/30 backdrop-blur-sm rounded-xl p-4 text-center border dark:border-gray-600">
                                <div class="text-2xl font-bold dark:text-white">{{ totalThemes }}</div>
                                <div class="text-sm text-blue-600 dark:text-blue-300">Temas</div>
                            </div>
                            <div class="bg-white/20 dark:bg-gray-900/30 backdrop-blur-sm rounded-xl p-4 text-center border dark:border-gray-600">
                                <div class="text-2xl font-bold dark:text-white">{{ totalContents }}</div>
                                <div class="text-sm text-blue-600 dark:text-blue-300">Contenidos</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenido Principal -->
            <div class="mt-6 min-h-screen">

                <div class="grid grid-cols-6 gap-8">

                    <!-- Sidebar Izquierdo - Lista de Módulos -->
                    <div class="col-span-2">
                        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 h-full flex flex-col">
                            <!-- Header del Sidebar -->
                            <div class="p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-gray-100 to-blue-100 dark:from-gray-700 dark:to-blue-900 rounded-t-xl">
                                <div class="flex items-center justify-between">
                                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                        <svg class="w-5 h-5 text-blue-500 dark:text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9 4.804A7.968 7.968 0 005.5 4c-1.255 0-2.443.29-3.5.804v10A7.969 7.969 0 015.5 14c1.669 0 3.218.51 4.5 1.385V4.804zM10.5 4c1.255 0 2.443.29 3.5.804v10A7.968 7.968 0 0014.5 14c-1.255 0-2.443-.29-3.5-.804V4.804z"/>
                                        </svg>
                                        Módulos
                                    </h2>
                                    <button
                                        @click="openModalModule()"
                                        class="p-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 dark:bg-blue-600 dark:hover:bg-blue-700 transition-colors shadow-sm"
                                        title="Crear nuevo módulo"
                                    >
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Lista de Módulos con estilos Tailwind -->
                            <div class="p-4 max-h-[680px] overflow-y-auto space-y-3">
                                <div
                                    v-for="(module, index) in dataModules"
                                    :key="module.id"
                                    class="bg-white border border-gray-200 dark:bg-gray-700 dark:border-gray-600 rounded-xl p-4 cursor-pointer transition-all duration-300 hover:shadow-lg hover:border-blue-300 dark:hover:border-blue-400 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 dark:hover:from-gray-700 dark:hover:to-blue-900"
                                    :class="{ 'border-blue-500 dark:border-blue-400 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-gray-700 dark:to-blue-900 shadow-lg transform scale-102': selectedTab === module.id }"
                                    @click="themesChanged(module, index)"
                                >
                                    <!-- Header del Módulo -->
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-start gap-3 flex-1 min-w-0">
                                            <div class="bg-gradient-to-r from-blue-500 to-indigo-500 text-white p-2.5 rounded-xl flex-shrink-0 shadow-sm">
                                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M9 4.804A7.968 7.968 0 005.5 4c-1.255 0-2.443.29-3.5.804v10A7.969 7.969 0 015.5 14c1.669 0 3.218.51 4.5 1.385V4.804zM10.5 4c1.255 0 2.443.29 3.5.804v10A7.968 7.968 0 0014.5 14c-1.255 0-2.443-.29-3.5-.804V4.804z"/>
                                                </svg>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h3 class="font-bold text-gray-900 dark:text-white mb-2 text-sm leading-tight">{{ module.description }}</h3>
                                                <div class="flex flex-col items-start gap-2">
                                                    <span class="bg-blue-100 dark:bg-gray-800 text-blue-700 dark:text-blue-600 px-2.5 py-1 rounded-full text-xs font-medium">
                                                        Posición {{ module.position || 0 }}
                                                    </span>
                                                    <!-- Indicador de Examen Regular -->
                                                    <Link
                                                        v-if="module.exam"
                                                        v-tippy="{ content: 'Panel preguntas y respuesta' , placement: 'bottom' }"
                                                        :href="route('aca_course_module_exam_view_details', [props.course.id, module.id, module.exam.id])"
                                                        class="btn btn-success btn-sm rounded-xl shadow-lg transition-all duration-500 hover:shadow-2xl hover:scale-[1.02]"
                                                    >
                                                        <svg class="w-3 h-3 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                                        </svg>
                                                        Examen
                                                    </Link>
                                                    <span v-else class="bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 px-2.5 py-1 rounded-full text-xs font-medium">
                                                        Sin Examen
                                                    </span>
                                                    <!-- Indicador de Simulacro -->
                                                    <Link
                                                        v-if="module.mock_exam"
                                                        v-tippy="{ content: 'Panel preguntas y respuesta del simulacro' , placement: 'bottom' }"
                                                        :href="route('aca_course_module_exam_view_details', [props.course.id, module.id, module.mock_exam.id])"
                                                        class="btn btn-warning btn-sm rounded-xl shadow-lg transition-all duration-500 hover:shadow-2xl hover:scale-[1.02]"
                                                    >
                                                        <svg class="w-3 h-3 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                                        </svg>
                                                        Simulacro
                                                    </Link>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Menú de Acciones Principales -->
                                        <div class="flex flex-col gap-1.5">
                                            <button
                                                @click.stop="openModalModule(module)"
                                                class="p-1.5 bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-blue-300 rounded-lg transition-all hover:bg-blue-200 dark:hover:bg-blue-800/70 group"
                                                v-tippy="{ content: 'Editar módulo' , placement: 'right' }"
                                            >
                                                <icon-pencil-paper class="w-4 h-4 group-hover:scale-110 transition-transform" />
                                            </button>
                                            <button
                                                @click.stop="openModalModuleExam(module)"
                                                class="p-1.5 rounded-lg transition-all duration-300"
                                                 :class="module.exam
                                                ? 'bg-gradient-to-r from-purple-500 to-indigo-500 hover:from-purple-600 hover:to-indigo-600 text-white shadow-purple-200 dark:shadow-purple-900/30'
                                                : 'bg-gradient-to-r from-green-500 to-emerald-500 hover:from-green-600 hover:to-emerald-600 text-white shadow-green-200 dark:shadow-green-900/30'"
                                                v-tippy="{
                                                    content: module.exam ? 'Configurar examen existente' : 'Crear nuevo examen para este módulo',
                                                    placement: 'right'
                                                }"
                                            >
                                                <svg v-if="module.exam" class="w-4 h-4 opacity-75" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640">
                                                    <path d="M128.1 64C92.8 64 64.1 92.7 64.1 128L64.1 512C64.1 547.3 92.8 576 128.1 576L274.3 576L285.2 521.5C289.5 499.8 300.2 479.9 315.8 464.3L448 332.1L448 234.6C448 217.6 441.3 201.3 429.3 189.3L322.8 82.7C310.8 70.7 294.5 64 277.6 64L128.1 64zM389.6 240L296.1 240C282.8 240 272.1 229.3 272.1 216L272.1 122.5L389.6 240zM332.3 530.9L320.4 590.5C320.2 591.4 320.1 592.4 320.1 593.4C320.1 601.4 326.6 608 334.7 608C335.7 608 336.6 607.9 337.6 607.7L397.2 595.8C409.6 593.3 421 587.2 429.9 578.3L548.8 459.4L468.8 379.4L349.9 498.3C341 507.2 334.9 518.6 332.4 531zM600.1 407.9C622.2 385.8 622.2 350 600.1 327.9C578 305.8 542.2 305.8 520.1 327.9L491.3 356.7L571.3 436.7L600.1 407.9z"/>
                                                </svg>
                                                <svg v-else class="w-4 h-4 opacity-75" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640">
                                                    <path d="M128 64C92.7 64 64 92.7 64 128L64 512C64 547.3 92.7 576 128 576L308 576C285.3 544.5 272 505.8 272 464C272 363.4 349.4 280.8 448 272.7L448 234.6C448 217.6 441.3 201.3 429.3 189.3L322.7 82.7C310.7 70.7 294.5 64 277.5 64L128 64zM389.5 240L296 240C282.7 240 272 229.3 272 216L272 122.5L389.5 240zM464 608C543.5 608 608 543.5 608 464C608 384.5 543.5 320 464 320C384.5 320 320 384.5 320 464C320 543.5 384.5 608 464 608zM464 508C475 508 484 517 484 528C484 539 475 548 464 548C453 548 444 539 444 528C444 517 453 508 464 508zM464 408C452.4 408 442.7 416.2 440.5 427.2C438.7 435.9 430.3 441.5 421.6 439.7C412.9 437.9 407.3 429.5 409.1 420.8C414.3 395.2 436.9 376 464 376C494.9 376 520 401.1 520 432C520 451.8 508.3 469.8 490.2 477.9L479.8 482.5C478.6 490.2 472 496 464 496C455.2 496 448 488.8 448 480C448 468.8 454.6 458.7 464.8 454.1L477.2 448.6C483.8 445.7 488 439.2 488 432C488 418.7 477.3 408 464 408z"/>
                                                </svg>
                                            </button>
                                            <button
                                                @click.stop="openModalModuleMockExam(module)"
                                                class="p-1.5 rounded-lg transition-all duration-300"
                                                :class="module.mock_exam
                                                ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white shadow-amber-200 dark:shadow-amber-900/30'
                                                : 'bg-gradient-to-r from-orange-400 to-amber-500 hover:from-orange-500 hover:to-amber-600 text-white shadow-orange-200 dark:shadow-orange-900/30'"
                                                v-tippy="{
                                                    content: module.mock_exam ? 'Configurar simulacro existente' : 'Crear nuevo simulacro para este módulo',
                                                    placement: 'right'
                                                }"
                                            >
                                                <svg class="w-4 h-4 opacity-75" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512">
                                                    <path d="M256 0C256 68.4 200.4 124 132 132C132 200.4 76.4 256 8 256C76.4 256 132 311.6 132 380C200.4 380 256 435.6 256 504C256 435.6 311.6 380 380 380C380 311.6 435.6 256 504 256C435.6 256 380 200.4 380 132C311.6 132 256 68.4 256 0z"/>
                                                </svg>
                                            </button>
                                            <button
                                                @click.stop="deleteModule(module)"
                                                class="p-1.5 bg-red-100 dark:bg-red-900/50 text-red-600 dark:text-red-300 rounded-lg transition-all hover:bg-red-200 dark:hover:bg-red-800/70 group"
                                                v-tippy="{ content: 'Eliminar módulo' , placement: 'right' }"
                                            >
                                                <icon-trash-lines class="w-4 h-4 group-hover:scale-110 transition-transform" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contenido Central - Gestión de Temas y Contenidos -->
                    <div class="col-span-4">
                        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
                            <!-- Header del Contenido Central -->
                            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-1">
                                            {{ selectedModule?.description || 'Selecciona un módulo' }}
                                        </h2>
                                        <p class="text-gray-500 dark:text-gray-400">
                                            {{ dataThemes.length }} temas • {{ totalContentsInModule(dataThemes) }} contenidos
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <button
                                            v-if="selectedModule"
                                            @click="showModalDocents(selectedModule)"
                                            class="btn btn-success text-xs uppercase"
                                        >
                                            <IconUserPlus class="w-4 h-4 mr-2"/>
                                            Docentes
                                        </button>
                                        <button
                                            v-if="selectedModule"
                                            @click="openModalTheme"
                                            class="btn btn-primary text-xs uppercase"
                                        >
                                            <IconPlus class="w-4 h-4 mr-2"/>
                                            Nuevo Tema
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Lista de Temas -->
                            <div class="p-6">
                                <div v-if="dataThemes.length > 0" class="space-y-4">
                                    <div
                                        v-for="(theme, key) in dataThemes"
                                        :key="theme.id"
                                        class="bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl p-5 cursor-pointer transition-all duration-300 hover:shadow-md hover:border-indigo-300 dark:hover:border-indigo-400 hover:bg-gradient-to-r hover:from-indigo-50 hover:to-purple-50 dark:hover:from-gray-700 dark:hover:to-purple-900 group"

                                    >
                                        <!-- Cabecera del Tema -->
                                        <div class="flex items-start justify-between mb-3">
                                            <div class="flex items-start gap-3 flex-1">
                                                <div class="bg-gradient-to-r from-indigo-500 to-purple-500 text-white p-2 rounded-lg flex-shrink-0 group-hover:scale-105 transition-transform">
                                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/>
                                                    </svg>
                                                </div>
                                                <div class="flex-1">
                                                    <h3 class="font-semibold text-gray-900 dark:text-white mb-2 text-base group-hover:text-indigo-700 dark:group-hover:text-indigo-300 transition-colors">{{ theme.description }}</h3>
                                                    <div class="flex items-center gap-4 text-sm">
                                                        <span class="flex items-center gap-1.5 bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 px-2.5 py-1 rounded-full font-medium">
                                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                                                <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                                            </svg>
                                                            Posición {{ theme.position }}
                                                        </span>
                                                        <span class="flex items-center gap-1.5 bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 px-2.5 py-1 rounded-full font-medium">
                                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                                                <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                                                <path fill-rule="evenodd" d="M4 5a2 2 0 012-2v1a1 1 0 102 0V3h4v1a1 1 0 102 0V3a2 2 0 012-2v5a2 2 0 01-2 2H6a2 2 0 01-2-2V5z" clip-rule="evenodd"/>
                                                            </svg>
                                                            {{ theme.contents?.length || 0 }} contenidos
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Estado del Tema -->
                                            <div class="flex flex-col gap-2">
                                                <div class="flex items-center justify-end gap-2">
                                                    <span
                                                        class="px-3 py-1 rounded-full text-xs font-medium transition-all duration-300"
                                                        :class="theme.contents?.length > 0
                                                            ? 'bg-green-100 dark:bg-green-900/50 text-green-700 dark:text-green-300 border border-green-200 dark:border-green-800'
                                                            : 'bg-yellow-100 dark:bg-yellow-900/50 text-yellow-700 dark:text-yellow-300 border border-yellow-200 dark:border-yellow-800'"
                                                    >
                                                        {{ theme.contents?.length > 0 ? '✓ Contenido agregado' : '⚠ Sin contenido' }}
                                                    </span>
                                                </div>
                                                <div class="flex flex-rows items-center justify-end gap-2">
                                                    <button @click="openModalTheme(theme)"
                                                        type="button"
                                                        v-tippy="{content: 'Editar', placement: 'bottom'}"
                                                        class="p-1.5 bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-blue-300 rounded-lg transition-colors hover:bg-blue-200 dark:hover:bg-blue-800/70 group">
                                                        <icon-pencil-paper class="w-4 h-4" />
                                                    </button>
                                                    <button @click="viewContents(theme, key)"
                                                        type="button"
                                                        v-tippy="{content: 'Contenido', placement: 'bottom'}"
                                                        class="p-1.5 bg-yellow-100 dark:bg-yellow-900/50 text-yellow-600 dark:text-yellow-300 rounded-lg transition-colors hover:bg-yellow-200 dark:hover:bg-yellow-800/70 group">
                                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640">
                                                            <path fill="currentColor" d="M320 205.3L320 514.6L320.5 514.4C375.1 491.7 433.7 480 492.8 480L512 480L512 160L492.8 160C450.6 160 408.7 168.4 369.7 184.6C352.9 191.6 336.3 198.5 320 205.3zM294.9 125.5L320 136L345.1 125.5C391.9 106 442.1 96 492.8 96L528 96C554.5 96 576 117.5 576 144L576 496C576 522.5 554.5 544 528 544L492.8 544C442.1 544 391.9 554 345.1 573.5L332.3 578.8C324.4 582.1 315.6 582.1 307.7 578.8L294.9 573.5C248.1 554 197.9 544 147.2 544L112 544C85.5 544 64 522.5 64 496L64 144C64 117.5 85.5 96 112 96L147.2 96C197.9 96 248.1 106 294.9 125.5z"/>
                                                        </svg>
                                                    </button>
                                                    <button @click="deleteTheme(theme.id)"
                                                        v-tippy="{content: 'Eliminar', placement: 'bottom'}"
                                                        type="button"
                                                        class="p-1.5 bg-red-100 dark:bg-red-900/50 text-red-600 dark:text-red-300 rounded-lg transition-colors hover:bg-red-200 dark:hover:bg-red-800/70 group">
                                                        <icon-trash-lines class="w-4 h-4" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Preview de Contenidos -->
                                        <div v-if="theme.contents?.length > 0" class="mt-4">
                                            <div class="flex items-center justify-between mb-3">
                                                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                                    Contenidos ({{ theme.contents.length }})
                                                </span>
                                                <button
                                                    v-if="theme.contents.length > 5"
                                                    @click="viewContents(theme, key)"
                                                    class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium flex items-center gap-1"
                                                >
                                                    Ver todos
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="space-y-2">
                                                <template
                                                    v-for="content in theme.contents.slice(0, 5)"
                                                    :key="content.id"
                                                >
                                                    <div
                                                        @click="isContentClickable(content.is_file) ? openContentPreview(content) : null"
                                                        class="p-2.5 rounded-lg border transition-all duration-200"
                                                        :class="[
                                                            getContentTypeClasses(content.is_file).bg,
                                                            getContentTypeClasses(content.is_file).border,
                                                            isContentClickable(content.is_file)
                                                                ? 'cursor-pointer hover:shadow-md hover:scale-[1.01]'
                                                                : 'cursor-default opacity-90'
                                                        ]"

                                                    >
                                                        <div class="flex items-center gap-3">
                                                            <div class="flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center" :class="getContentTypeClasses(content.is_file).badge">
                                                                <svg v-if="content.is_file == '0'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                                    <path d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zM14.553 7.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z"/>
                                                                </svg>
                                                                <svg v-else-if="content.is_file == '1'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                                    <path fill-rule="evenodd" d="M12.586 4.586a2 2 0 112.828 2.828l-3 3a2 2 0 01-2.828 0 1 1 0 00-1.414 1.414 4 4 0 005.656 0l3-3a4 4 0 00-5.656-5.656l-1.5 1.5a1 1 0 101.414 1.414l1.5-1.5zm-5 5a2 2 0 012.828 0 1 1 0 101.414-1.414 4 4 0 00-5.656 0l-3 3a4 4 0 105.656 5.656l1.5-1.5a1 1 0 10-1.414-1.414l-1.5 1.5a2 2 0 11-2.828-2.828l3-3z" clip-rule="evenodd"/>
                                                                </svg>
                                                                <svg v-else-if="content.is_file == '2'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                                    <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/>
                                                                </svg>
                                                                <svg v-else-if="content.is_file == '3'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                                    <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"/>
                                                                </svg>
                                                                <svg v-else class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                                    <path fill-rule="evenodd" d="M6 2a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7.414A2 2 0 0015.414 6L12 2.586A2 2 0 0010.586 2H6zm5 6a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V8z" clip-rule="evenodd"/>
                                                                </svg>
                                                            </div>
                                                            <div class="flex-1 min-w-0">
                                                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate">
                                                                    {{ content.description }}
                                                                </p>
                                                            </div>
                                                            <span class="flex-shrink-0 text-xs px-2 py-1 rounded-full font-medium" :class="getContentTypeClasses(content.is_file).badge">
                                                                {{ getContentTypeName(content.is_file) }}
                                                            </span>
                                                            <svg v-if="isContentClickable(content.is_file)" class="w-4 h-4 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                            </svg>
                                                        </div>
                                                        <div v-if="content.is_file == 3" class="w-full text-center mt-2">
                                                            Haga click para ver el enlace de asistencia
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div v-else class="empty-state">
                                    <div class="text-center py-16 border-2 border-dashed border-gray-200 dark:border-gray-600 rounded-xl">
                                        <div class="w-20 h-20 bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-600 rounded-full flex items-center justify-center mx-auto mb-6">
                                            <svg class="w-10 h-10 text-gray-400 dark:text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                                <path fill-rule="evenodd" d="M4 5a2 2 0 012-2v1a1 1 0 102 0V3h4v1a1 1 0 102 0V3a2 2 0 012-2v5a2 2 0 01-2 2H6a2 2 0 01-2-2V5z" clip-rule="evenodd"/>
                                            </svg>
                                        </div>
                                        <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-3">No hay temas disponibles</h3>
                                        <p class="text-gray-500 dark:text-gray-400 mb-6 max-w-md mx-auto">Comienza agregando tu primer tema para organizar el contenido del módulo de manera estructurada.</p>
                                        <button v-if="selectedModule" @click="openModalTheme()" class="bg-gradient-to-r from-blue-500 to-indigo-500 text-white px-6 py-3 rounded-lg font-medium hover:from-blue-600 hover:to-indigo-600 transition-all duration-300 shadow-md hover:shadow-lg transform hover:scale-105 inline-flex items-center gap-2">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
                                            </svg>
                                            Crear Primer Tema
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<!-- Todos los modales existentes (sin cambios) -->
<!-- Modal para Temas -->
        <ModalLarge :show="displayThemeModal" :onClose="closeModalTheme" :icon="'/img/temas-importantes.png'">
            <template #title>{{ themeForm.module_name }}</template>
            <template #message>{{ themeForm.id ? 'Editar tema' : 'Nuevo tema' }}</template>
            <template #content>
                <div class="p-5">
                    <div class="space-y-4">
                        <div class="">
                            <label>Posición</label>
                            <input v-model="themeForm.position" id="themposition" type="text" class="form-input" placeholder="Posición" />
                            <InputError :message="themeForm.errors.position" class="mt-2" />
                        </div>
                        <div class="">
                            <label>Descripción</label>
                            <textarea v-model="themeForm.description" id="themdescription" type="text" class="form-input" placeholder="Descripción" rows="4" ></textarea>
                            <InputError :message="themeForm.errors.description" class="mt-2" />
                        </div>
                    </div>
                </div>
            </template>
            <template #buttons>
                <PrimaryButton @click="saveTheme" :class="{ 'opacity-25': btnThemeLoading }" :disabled="btnThemeLoading">
                    <svg v-show="btnThemeLoading" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                        <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                    </svg>
                    Guardar
                </PrimaryButton>
            </template>
        </ModalLarge>
<!-- Modal para Contenidos -->
         <ModalLargeX :show="viewTaskModal" :onClose="closeModalContents" :icon="'/img/material.png'">
            <template #title>{{ contentForm.theme_name }}</template>
            <template #message>Contenido del tema seleccionado</template>
            <template #content>
                <div class="p-5">
                    <div class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                            <div class="sm:col-span-1">
                                <input v-model="contentForm.position" id="conposition" type="text" class="form-input" placeholder="Posición" />
                                <div class="text-danger text-sm mt-1" v-if="contentForm.errors.position">{{ contentForm.errors.position }}</div>
                            </div>
                            <div class="sm:col-span-1">
                                <select v-model="contentForm.is_file" id="ctnSelect2" class="form-select text-white-dark" required>
                                    <option value="1">Link de archivo</option>
                                    <option value="0">frame de vídeo</option>
                                    <option value="3">Link videoconferencia</option>
                                    <option value="5">Webinar (YouTube/Vimeo)</option>
                                    <option value="2">Subir Archivo</option>
                                    <option value="6">Texto / HTML</option>
                                    <!-- <option value="4">Examen</option> -->
                                </select>
                                <div class="text-danger text-sm mt-1" v-if="contentForm.errors.is_file">{{ contentForm.errors.is_file }}</div>
                            </div>
                            <div class="sm:col-span-2">
                                <input v-model="contentForm.description" id="condescription" type="text" class="form-input" placeholder="Descripción" />
                                <div class="text-danger text-sm mt-1" v-if="contentForm.errors.description">{{ contentForm.errors.description }}</div>
                            </div>
                            <div v-if="contentForm.is_file == 2" class="sm:col-span-4">
                                <label for="ctnFile">Archivo</label>
                                <input @change="handleFileChangeContent" id="ctnFile" type="file" class="form-input file:py-2 file:px-4 file:border-0 file:font-semibold p-0 file:bg-primary/90 ltr:file:mr-5 rtl:file:ml-5 file:text-white file:hover:bg-primary" required />
                                <div class="text-danger text-sm mt-1" v-if="contentForm.errors.content">{{ contentForm.errors.content }}</div>
                            </div>
                            <div v-else class="sm:col-span-4">
                                <textarea v-model="contentForm.content" id="concontent" rows="3" class="form-textarea" placeholder="Contenido" quired></textarea>
                                <div class="text-danger text-sm mt-1" v-if="contentForm.errors.content">{{ contentForm.errors.content }}</div>
                            </div>
                            <div class="sm:col-span-4 flex justify-end">
                                <PrimaryButton :type="'button'" @click="saveContent" :class="{ 'opacity-25': btnContentLoading }" :disabled="btnContentLoading">
                                    <svg v-show="btnContentLoading" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                                        <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                                    </svg>
                                    Cuardar Contenido
                                </PrimaryButton>
                            </div>
                        </div>
                    </div>
                    <div v-if="dataContents.length > 0" class="mt-6 p-4 h-64 overflow-y-auto rounded-lg bg-white border border-blue-50" >
                        <div class="px-6 py-4">
                            <ol class="relative border-s border-gray-200 dark:border-gray-700">
                                <li v-for="(conte, hy) in dataContents"class="mb-10 ms-6">
                                    <span class="absolute flex items-center justify-center w-8 h-8 bg-blue-100 rounded-full -start-4 ring-8 ring-white dark:ring-gray-900 dark:bg-blue-900">
                                        <svg v-if="conte.is_file == 0" class="w-4 h-4 text-blue-800 dark:text-blue-300" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512">
                                            <path d="M256 0L576 0c35.3 0 64 28.7 64 64l0 224c0 35.3-28.7 64-64 64l-320 0c-35.3 0-64-28.7-64-64l0-224c0-35.3 28.7-64 64-64zM476 106.7C471.5 100 464 96 456 96s-15.5 4-20 10.7l-56 84L362.7 169c-4.6-5.7-11.5-9-18.7-9s-14.2 3.3-18.7 9l-64 80c-5.8 7.2-6.9 17.1-2.9 25.4s12.4 13.6 21.6 13.6l80 0 48 0 144 0c8.9 0 17-4.9 21.2-12.7s3.7-17.3-1.2-24.6l-96-144zM336 96a32 32 0 1 0 -64 0 32 32 0 1 0 64 0zM64 128l96 0 0 256 0 32c0 17.7 14.3 32 32 32l128 0c17.7 0 32-14.3 32-32l0-32 160 0 0 64c0 35.3-28.7 64-64 64L64 512c-35.3 0-64-28.7-64-64L0 192c0-35.3 28.7-64 64-64zm8 64c-8.8 0-16 7.2-16 16l0 16c0 8.8 7.2 16 16 16l16 0c8.8 0 16-7.2 16-16l0-16c0-8.8-7.2-16-16-16l-16 0zm0 104c-8.8 0-16 7.2-16 16l0 16c0 8.8 7.2 16 16 16l16 0c8.8 0 16-7.2 16-16l0-16c0-8.8-7.2-16-16-16l-16 0zm0 104c-8.8 0-16 7.2-16 16l0 16c0 8.8 7.2 16 16 16l16 0c8.8 0 16-7.2 16-16l0-16c0-8.8-7.2-16-16-16l-16 0zm336 16l0 16c0 8.8 7.2 16 16 16l16 0c8.8 0 16-7.2 16-16l0-16c0-8.8-7.2-16-16-16l-16 0c-8.8 0-16 7.2-16 16z"/>
                                        </svg>
                                        <svg v-else-if="conte.is_file == 3" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-800 dark:text-blue-300" fill="currentColor" viewBox="0 0 384 512">
                                            <path d="M73 39c-14.8-9.1-33.4-9.4-48.5-.9S0 62.6 0 80L0 432c0 17.4 9.4 33.4 24.5 41.9s33.7 8.1 48.5-.9L361 297c14.3-8.7 23-24.2 23-41s-8.7-32.2-23-41L73 39z"/>
                                        </svg>
                                        <svg v-else-if="conte.is_file == 4" class="w-4 h-4 text-blue-800 dark:text-blue-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512">
                                            <path fill="currentColor" d="M0 64C0 28.7 28.7 0 64 0L224 0l0 128c0 17.7 14.3 32 32 32l128 0 0 38.6C310.1 219.5 256 287.4 256 368c0 59.1 29.1 111.3 73.7 143.3c-3.2 .5-6.4 .7-9.7 .7L64 512c-35.3 0-64-28.7-64-64L0 64zm384 64l-128 0L256 0 384 128zm48 96a144 144 0 1 1 0 288 144 144 0 1 1 0-288zm0 240a24 24 0 1 0 0-48 24 24 0 1 0 0 48zM368 321.6l0 6.4c0 8.8 7.2 16 16 16s16-7.2 16-16l0-6.4c0-5.3 4.3-9.6 9.6-9.6l40.5 0c7.7 0 13.9 6.2 13.9 13.9c0 5.2-2.9 9.9-7.4 12.3l-32 16.8c-5.3 2.8-8.6 8.2-8.6 14.2l0 14.8c0 8.8 7.2 16 16 16s16-7.2 16-16l0-5.1 23.5-12.3c15.1-7.9 24.5-23.6 24.5-40.6c0-25.4-20.6-45.9-45.9-45.9l-40.5 0c-23 0-41.6 18.6-41.6 41.6z"/>
                                        </svg>
                                        <svg v-else-if="conte.is_file == 5" class="w-4 h-4 text-blue-800 dark:text-blue-300" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zm12.553 1.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z"/>
                                        </svg>
                                        <svg v-else class="w-4 h-4 text-blue-800 dark:text-blue-300" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                                            <path d="M320 464c8.8 0 16-7.2 16-16l0-288-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16l256 0zM0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 448c0 35.3-28.7 64-64 64L64 512c-35.3 0-64-28.7-64-64L0 64z"/>
                                        </svg>
                                    </span>
                                    <div class="p-4 bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-700 dark:border-gray-600">
                                        <div class="items-center justify-between mb-3 sm:flex">
                                            <button @click="deleteContent(conte.id,hy)" type="button" class="mb-1 text-xs font-normal text-gray-400 sm:order-last sm:mb-0 uppercase">Eliminar</button>
                                            <div class="text-sm font-normal text-gray-500 lex dark:text-gray-300">{{ conte.description }}</div>
                                        </div>
                                        <template v-if="conte.is_file == 0" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700">
                                            <div v-html="modifiedContent(conte.content)" class="m-0"></div>
                                        </template>
                                        <template v-else-if="conte.is_file == 5 || conte.is_file == 6">
                                            <div v-html="modifiedContent(conte.content)" class="m-0"></div>
                                        </template>
                                        <a v-else-if="conte.is_file == 1" :href="conte.content" target="_blank" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700">
                                            <svg class="w-3.5 h-3.5 me-2.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M14.707 7.793a1 1 0 0 0-1.414 0L11 10.086V1.5a1 1 0 0 0-2 0v8.586L6.707 7.793a1 1 0 1 0-1.414 1.414l4 4a1 1 0 0 0 1.416 0l4-4a1 1 0 0 0-.002-1.414Z"/>
                                                <path d="M18 12h-2.55l-2.975 2.975a3.5 3.5 0 0 1-4.95 0L4.55 12H2a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2Zm-3 5a1 1 0 1 1 0-2 1 1 0 0 1 0 2Z"/>
                                            </svg> Descargar Archivo
                                        </a>
                                        <a v-else-if="conte.is_file == 3" :href="conte.content" target="_blank" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700">
                                            <svg class="w-3.5 h-3.5 me-2.5" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512">
                                                <path d="M0 128C0 92.7 28.7 64 64 64l256 0c35.3 0 64 28.7 64 64l0 256c0 35.3-28.7 64-64 64L64 448c-35.3 0-64-28.7-64-64L0 128zM559.1 99.8c10.4 5.6 16.9 16.4 16.9 28.2l0 256c0 11.8-6.5 22.6-16.9 28.2s-23 5-32.9-1.6l-96-64L416 337.1l0-17.1 0-128 0-17.1 14.2-9.5 96-64c9.8-6.5 22.4-7.2 32.9-1.6z"/>
                                            </svg> Unirse
                                        </a>
                                        <button v-else-if="conte.is_file == 4" @click="opemModalConfigExam(conte)" type="button" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700">
                                            <svg class="w-3.5 h-3.5 me-2.5" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                                <path d="M495.9 166.6c3.2 8.7 .5 18.4-6.4 24.6l-43.3 39.4c1.1 8.3 1.7 16.8 1.7 25.4s-.6 17.1-1.7 25.4l43.3 39.4c6.9 6.2 9.6 15.9 6.4 24.6c-4.4 11.9-9.7 23.3-15.8 34.3l-4.7 8.1c-6.6 11-14 21.4-22.1 31.2c-5.9 7.2-15.7 9.6-24.5 6.8l-55.7-17.7c-13.4 10.3-28.2 18.9-44 25.4l-12.5 57.1c-2 9.1-9 16.3-18.2 17.8c-13.8 2.3-28 3.5-42.5 3.5s-28.7-1.2-42.5-3.5c-9.2-1.5-16.2-8.7-18.2-17.8l-12.5-57.1c-15.8-6.5-30.6-15.1-44-25.4L83.1 425.9c-8.8 2.8-18.6 .3-24.5-6.8c-8.1-9.8-15.5-20.2-22.1-31.2l-4.7-8.1c-6.1-11-11.4-22.4-15.8-34.3c-3.2-8.7-.5-18.4 6.4-24.6l43.3-39.4C64.6 273.1 64 264.6 64 256s.6-17.1 1.7-25.4L22.4 191.2c-6.9-6.2-9.6-15.9-6.4-24.6c4.4-11.9 9.7-23.3 15.8-34.3l4.7-8.1c6.6-11 14-21.4 22.1-31.2c5.9-7.2 15.7-9.6 24.5-6.8l55.7 17.7c13.4-10.3 28.2-18.9 44-25.4l12.5-57.1c2-9.1 9-16.3 18.2-17.8C227.3 1.2 241.5 0 256 0s28.7 1.2 42.5 3.5c9.2 1.5 16.2 8.7 18.2 17.8l12.5 57.1c15.8 6.5 30.6 15.1 44 25.4l55.7-17.7c8.8-2.8 18.6-.3 24.5 6.8c8.1 9.8 15.5 20.2 22.1 31.2l4.7 8.1c6.1 11 11.4 22.4 15.8 34.3zM256 336a80 80 0 1 0 0-160 80 80 0 1 0 0 160z"/>
                                            </svg>
                                            Configurar preguntas y respuestas
                                        </button>
                                        <a v-else :href="getPath(conte.content)" target="_blank" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:outline-none focus:ring-gray-100 focus:text-blue-700 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-600 dark:hover:text-white dark:hover:bg-gray-700 dark:focus:ring-gray-700">
                                            <svg class="w-3.5 h-3.5 me-2.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M14.707 7.793a1 1 0 0 0-1.414 0L11 10.086V1.5a1 1 0 0 0-2 0v8.586L6.707 7.793a1 1 0 1 0-1.414 1.414l4 4a1 1 0 0 0 1.416 0l4-4a1 1 0 0 0-.002-1.414Z"/>
                                                <path d="M18 12h-2.55l-2.975 2.975a3.5 3.5 0 0 1-4.95 0L4.55 12H2a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2Zm-3 5a1 1 0 1 1 0-2 1 1 0 0 1 0 2Z"/>
                                            </svg> Descargar Archivo
                                        </a>
                                    </div>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>
            </template>
        </ModalLargeX>
<!-- Modal para Módulos -->
        <ModalLarge :show="displayModuleModal" :onClose="closeModalModule" :icon="'/img/temas-importantes.png'">
            <template #title>Mantenimiento</template>
            <template #message>{{ moduleForm.id ? 'Editar Modulo' : 'Nuevo Modulo' }}</template>
            <template #content>
                <div class="p-5">
                    <div class="space-y-4">
                        <div class="">
                            <label>Posición</label>
                            <input v-model="moduleForm.position" id="modposition" type="text" class="form-input" placeholder="Posición" />
                            <InputError :message="moduleForm.errors.position" class="mt-2" />
                        </div>
                        <div class="">
                            <label>Descripción</label>
                            <textarea v-model="moduleForm.description" id="moddescription" type="text" class="form-input" placeholder="Descripción" rows="4" ></textarea>
                            <InputError :message="moduleForm.errors.description" class="mt-2" />
                        </div>
                        <div class="flex items-center gap-3 mt-4">
                            <input
                                type="checkbox"
                                id="allow_certificate_download"
                                v-model="moduleForm.allow_certificate_download"
                                class="form-checkbox h-5 w-5 text-blue-600 dark:text-blue-400 rounded border-gray-300 dark:border-gray-600 focus:ring-blue-500 dark:focus:ring-blue-400"
                            />
                            <label for="allow_certificate_download" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Permitir descarga de certificado para este módulo
                            </label>
                        </div>
                        <div class="mt-4">
                            <InputLabel for="certificate_description" value="Descripción del certificado" class="mb-1" />
                            <textarea 
                                v-model="moduleForm.certificate_description" 
                                id="certificate_description" 
                                type="text" 
                                class="form-input"
                                placeholder="Descripción personalizada que aparecerá en el certificado del módulo" 
                                rows="4"
                                :disabled="!moduleForm.allow_certificate_download"
                                :class="{ 'opacity-50 cursor-not-allowed': !moduleForm.allow_certificate_download }"
                            ></textarea>
                            <p class="text-xs text-gray-500 mt-1" :class="{ 'opacity-50': !moduleForm.allow_certificate_download }">Esta descripción aparecerá en el certificado del estudiante cuando complete este módulo.</p>
                        </div>
                        <div class="mt-4">
                            <InputLabel for="certificate_title" value="Título del certificado" class="mb-1" />
                            <input 
                                v-model="moduleForm.certificate_title" 
                                id="certificate_title" 
                                type="text" 
                                class="form-input"
                                placeholder="Título personalizado que aparecerá en el certificado del módulo"
                                :disabled="!moduleForm.allow_certificate_download"
                                :class="{ 'opacity-50 cursor-not-allowed': !moduleForm.allow_certificate_download }"
                            />
                            <p class="text-xs text-gray-500 mt-1" :class="{ 'opacity-50': !moduleForm.allow_certificate_download }">Este título reemplazará el título por defecto del certificado.</p>
                        </div>
                    </div>
                </div>
            </template>
            <template #buttons>
                <PrimaryButton @click="saveModule" :class="{ 'opacity-25': btnModuleLoading }" :disabled="btnModuleLoading">
                    <svg v-show="btnModuleLoading" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                        <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                    </svg>
                    Guardar
                </PrimaryButton>
            </template>
        </ModalLarge>
<!-- Modal para Docentes -->
         <ModalLarge :show="displayModalDocents" :onClose="closeModalDocents">
            <template #title>{{ dataModalModule.description }}</template>
            <template #message>Docentes</template>
            <template #content>
                <div>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center px-4 py-2">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Docentes
                            </h3>
                            <span class="text-xs font-medium text-gray-400">Seleccionar</span>
                        </div>

                        <div v-for="(row, go) in course.teachers" :key="go"
                            @click="course.teachers.length > 1 ? formModuleTeacher.teacher_id = row.teacher_id : null"
                            :class="[
                                'group flex items-center justify-between p-4 rounded-xl border transition-all duration-200 cursor-pointer',
                                formModuleTeacher.teacher_id === row.teacher_id
                                    ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-900/20 shadow-sm'
                                    : 'border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-500 hover:shadow-md'
                            ]"
                        >
                            <div class="flex items-center space-x-4">
                                <div class="relative">
                                    <img v-if="row.teacher.person.image"
                                        class="w-12 h-12 rounded-full object-cover border-2 border-white shadow-sm"
                                        :src="getPath(row.teacher.person.image)"
                                        :alt="row.teacher.person.names">
                                    <img v-else
                                        class="w-12 h-12 rounded-full border-2 border-white shadow-sm"
                                        :src="`https://ui-avatars.com/api/?name=${row.teacher.person.names}&background=random&color=fff`"
                                        :alt="row.teacher.person.names">

                                    <div v-if="formModuleTeacher.teacher_id === row.teacher_id"
                                        class="absolute -top-1 -right-1 w-4 h-4 bg-indigo-600 rounded-full border-2 border-white flex items-center justify-center">
                                        <svg class="w-2 h-2 text-white" fill="currentColor" viewBox="0 0 20 20"><path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/></svg>
                                    </div>
                                </div>

                                <div>
                                    <h4 class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-indigo-600 transition-colors">
                                        {{ row.teacher.person.full_name }}
                                    </h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ row.teacher.person.email }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center">
                                <input v-if="course.teachers.length > 1"
                                    type="radio"
                                    :id="`radio-teacher-${go}`"
                                    :value="row.teacher_id"
                                    v-model="formModuleTeacher.teacher_id"
                                    class="w-5 h-5 text-indigo-600 bg-gray-100 border-gray-300 focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600"
                                />

                                <input v-else
                                    type="checkbox"
                                    :id="`checkbox-teacher-${go}`"
                                    :checked="formModuleTeacher.teacher_id === row.teacher_id"
                                    @change="toggleTeacher(row.teacher_id, $event)"
                                    class="w-5 h-5 text-indigo-600 bg-gray-100 border-gray-300 rounded focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <template #buttons>
                <PrimaryButton @click="saveModuleTeacher" :class="{ 'opacity-25': formModuleTeacher.processing }" :disabled="formModuleTeacher.processing">
                    <svg v-show="formModuleTeacher.processing" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                        <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                    </svg>
                    Guardar
                </PrimaryButton>
            </template>
        </ModalLarge>

<!-- Modal para Exámenes -->
        <ModalLargeXX
            :show="displayModelConfigExam"
            :onClose="closeModalConfigExam"
            :icon="'/img/icons8-examen-50.png'"
            style="z-index: 1000;"
        >
            <template #title>Configurar examen</template>
            <template #content>
                <div class="mt-6">
                    <div class="flex flex-col md:flex-row gap-4 items-center w-[90%] mx-auto">
                        <input v-model="formExam.description" type="text" placeholder="Descripción" class="form-input flex-1" />
                        <div class="flex ">
                            <div class="bg-[#eee] flex justify-center items-center ltr:rounded-l-md rtl:rounded-r-md px-3 font-semibold border ltr:border-r-0 rtl:border-l-0 border-[#e0e6ed] dark:border-[#17263c] dark:bg-[#1b2e4b]">
                                <svg class="w-4 h-4" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                                    <path d="M128 0c17.7 0 32 14.3 32 32l0 32 128 0 0-32c0-17.7 14.3-32 32-32s32 14.3 32 32l0 32 48 0c26.5 0 48 21.5 48 48l0 48L0 160l0-48C0 85.5 21.5 64 48 64l48 0 0-32c0-17.7 14.3-32 32-32zM0 192l448 0 0 272c0 26.5-21.5 48-48 48L48 512c-26.5 0-48-21.5-48-48L0 192zm64 80l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16zm128 0l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16zm144-16c-8.8 0-16 7.2-16 16l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0zM64 400l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16zm144-16c-8.8 0-16 7.2-16 16l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0zm112 16l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16z"/>
                                </svg>
                            </div>
                            <flat-pickr v-model="formExam.date_start" class="form-input rounded-l-none hover:rounded-l-none" :config="dateTime"></flat-pickr>
                        </div>
                        <div class="flex ">
                            <div class="bg-[#eee] flex justify-center items-center ltr:rounded-l-md rtl:rounded-r-md px-3 font-semibold border ltr:border-r-0 rtl:border-l-0 border-[#e0e6ed] dark:border-[#17263c] dark:bg-[#1b2e4b]">
                                <svg class="w-4 h-4" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                                    <path d="M128 0c17.7 0 32 14.3 32 32l0 32 128 0 0-32c0-17.7 14.3-32 32-32s32 14.3 32 32l0 32 48 0c26.5 0 48 21.5 48 48l0 48L0 160l0-48C0 85.5 21.5 64 48 64l48 0 0-32c0-17.7 14.3-32 32-32zM0 192l448 0 0 272c0 26.5-21.5 48-48 48L48 512c-26.5 0-48-21.5-48-48L0 192zm64 80l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16zm128 0l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16zm144-16c-8.8 0-16 7.2-16 16l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0zM64 400l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16zm144-16c-8.8 0-16 7.2-16 16l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0zm112 16l0 32c0 8.8 7.2 16 16 16l32 0c8.8 0 16-7.2 16-16l0-32c0-8.8-7.2-16-16-16l-32 0c-8.8 0-16 7.2-16 16z"/>
                                </svg>
                            </div>
                            <flat-pickr v-model="formExam.date_end" class="form-input rounded-l-none hover:rounded-l-none" :config="dateTime"></flat-pickr>
                        </div>
                        <div>
                            <select v-model="formExam.status" class="form-select">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                        <button @click="saveExam" v-can="'aca_cursos_examen_configuracion'" type="button" class="btn btn-primary text-xs">
                            <SpinnerLoading :display="formExam.processing" />
                            Guardar
                        </button>
                    </div>
                </div>
                <div class="mt-6 grid grid-cols-2 gap-6">
                    <div class="border rounded-lg px-6 py-4">
                        <h4 class="font-semibold text-lg dark:text-white-light mb-4">Preguntas</h4>
                        <textarea v-model="formQuestion.description" rows="4" placeholder="Descripción" class="form-textarea mb-4"></textarea>
                        <div class="flex flex-col md:flex-row gap-4 items-center w-full mx-auto">

                            <input v-model="formQuestion.scord" type="number" placeholder="Puntos" class="form-input" />
                            <select v-model="formQuestion.type" class="form-select">
                                <option value="Escribir">Escribir</option>
                                <option value="Alternativas">Alternativas</option>
                                <option value="Varias respuestas">Varias respuestas</option>
                                <option value="Subir Archivo">Subir Archivo</option>
                            </select>
                            <button @click="saveQuestion" type="button" class="btn btn-primary text-xs">
                                <SpinnerLoading :display="formQuestion.processing" />
                                Guardar
                            </button>
                            <button v-if="formQuestion.id" @click="canselEditQuestion" type="button" class="btn btn-danger text-xs">Cancelar</button>
                        </div>
                        <div class="mt-6 flex flex-col rounded-md border border-[#e0e6ed] dark:border-[#1b2e4b]">
                            <div v-for="(item, key) in questions">
                                <div class="border-b border-[#e0e6ed] dark:border-[#1b2e4b] px-4 py-2.5"
                                    :class="answersActive == item.id ? 'bg-primary text-white shadow-[0_1px_15px_1px_rgba(67,97,238,0.15)]' : ''"
                                >
                                    <div class="w-full flex justify-between items-center">
                                        <div>{{ item.description }}</div>
                                        <div>
                                            <div class="dropdown">
                                                <Popper :placement="'bottom-end'" offsetDistance="0" class="align-middle">
                                                    <button type="button" class="btn p-0 rounded-none border-0 shadow-none dropdown-toggle dark:text-white-dark hover:text-primary dark:hover:text-primary">
                                                        <icon-horizontal-dots class="rotate-90 opacity-70" />
                                                    </button>
                                                    <template #content="{ close }">
                                                        <ul @click="close()" class="whitespace-nowrap">
                                                            <li><a @click="editQuestion(item)" href="javascript:;">Editar</a></li>
                                                            <li><a @click="deleteQuestion(item.id)" href="javascript:;">Eliminar</a></li>
                                                            <li><a @click="configAnswer(item)" href="javascript:;">Respuestas</a></li>
                                                        </ul>
                                                    </template>
                                                </Popper>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="relative border rounded-lg px-6 py-4">
                        <!-- Overlay que bloquea el contenido -->
                        <div
                            v-if="isOverlayVisible"
                            class="absolute inset-0 bg-black bg-opacity-40 backdrop-blur-sm z-10 rounded-lg flex items-center justify-center"
                            >
                            <p class="text-white text-center">Elige una pregunta para continuar</p>
                        </div>
                        <h4 class="font-semibold text-lg dark:text-white-light mb-4">Respuestas</h4>
                        <textarea v-model="formAnswer.description" placeholder="Descripción" class="form-textarea mb-4" rows="4"></textarea>
                        <div class="flex flex-col md:flex-row gap-4 items-center w-full mx-auto">
                            <input v-model="formAnswer.score" type="number" placeholder="Puntos" class="form-input" />

                            <select v-model="formAnswer.correct" class="form-select">
                                <option value="1">Correcto</option>
                                <option value="0">Incorrecto</option>
                            </select>

                            <button @click="saveAnswer" class="btn btn-primary text-xs" type="button">
                                <SpinnerLoading :display="formAnswer.processing" />
                                Guardar
                            </button>
                            <button v-if="formAnswer.id" @click="canselEditAnswer" type="button" class="btn btn-danger text-xs">Cancelar</button>
                        </div>
                        <div class="mt-6">
                            <div class="p-4 mb-4 text-sm text-blue-800 border border-blue-300 rounded-lg bg-blue-50 dark:bg-gray-800 dark:text-blue-400 dark:border-blue-800">
                                <label>Tipo de respuesta: {{ formAnswer.type_answers }}</label>
                                <div v-for="answer in answersData">
                                    <div v-if="formAnswer.type_answers == 'Escribir'">

                                        <div>
                                            <div class="w-full flex justify-between items-center mb-2">
                                                <div class="">{{ answer.description }}</div>
                                                <div class="dropdown">
                                                    <Popper :placement="'bottom-end'" offsetDistance="0" class="align-middle">
                                                        <button type="button" class="btn p-0 rounded-none border-0 shadow-none dropdown-toggle dark:text-white-dark hover:text-primary dark:hover:text-primary">
                                                            <icon-horizontal-dots class="rotate-90 opacity-70" />
                                                        </button>
                                                        <template #content="{ close }">
                                                            <ul @click="close()" class="whitespace-nowrap">
                                                                <li><a @click="editAnswer(answer)" href="javascript:;">Editar</a></li>
                                                                <li><a @click="deleteAnswer(answer.id)" href="javascript:;">Eliminar</a></li>
                                                            </ul>
                                                        </template>
                                                    </Popper>
                                                </div>
                                            </div>
                                            <textarea id="ctnTextareax" rows="3" class="form-textarea" placeholder="Escribir respuesta"></textarea>
                                        </div>
                                        <p class="mt-2 text-sm text-red-600 dark:text-red-500"><span class="font-medium">NOTA!</span> El docente deberá calificar esta respuesta</p>
                                    </div>

                                    <div v-else-if="formAnswer.type_answers == 'Alternativas'" class="w-full flex justify-between items-center mb-2">
                                        <label class="inline-flex">
                                            <input :id="'rdbanswer-'+answer.id" type="radio" class="form-radio rounded-none" :checked="answer.correct" />
                                            <span>{{ answer.description }}</span>
                                        </label>
                                        <div class="dropdown">
                                            <Popper :placement="'bottom-end'" offsetDistance="0" class="align-middle">
                                                <button type="button" class="btn p-0 rounded-none border-0 shadow-none dropdown-toggle dark:text-white-dark hover:text-primary dark:hover:text-primary">
                                                    <icon-horizontal-dots class="rotate-90 opacity-70" />
                                                </button>
                                                <template #content="{ close }">
                                                    <ul @click="close()" class="whitespace-nowrap">
                                                        <li><a @click="editAnswer(answer)" href="javascript:;">Editar</a></li>
                                                        <li><a @click="deleteAnswer(answer.id)" href="javascript:;">Eliminar</a></li>
                                                    </ul>
                                                </template>
                                            </Popper>
                                        </div>
                                    </div>
                                    <div v-else-if="formAnswer.type_answers == 'Varias respuestas'" class="w-full flex justify-between items-center mb-2">
                                        <label class="inline-flex">
                                            <input :id="'cbxanswer-'+answer.id" type="checkbox" class="form-checkbox" :checked="answer.correct" />
                                            <span>{{ answer.description }}</span>
                                        </label>
                                        <div class="dropdown">
                                            <Popper :placement="'bottom-end'" offsetDistance="0" class="align-middle">
                                                <button type="button" class="btn p-0 rounded-none border-0 shadow-none dropdown-toggle dark:text-white-dark hover:text-primary dark:hover:text-primary">
                                                    <icon-horizontal-dots class="rotate-90 opacity-70" />
                                                </button>
                                                <template #content="{ close }">
                                                    <ul @click="close()" class="whitespace-nowrap">
                                                        <li><a @click="editAnswer(answer)" href="javascript:;">Editar</a></li>
                                                        <li><a @click="deleteAnswer(answer.id)" href="javascript:;">Eliminar</a></li>
                                                    </ul>
                                                </template>
                                            </Popper>
                                        </div>
                                    </div>
                                    <div v-else-if="formAnswer.type_answers == 'Subir Archivo'">
                                        <div class="w-full flex justify-between items-center mb-2">
                                            <div>
                                                <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white" for="small_size">{{ answer.description }}</label>
                                                <input class="block w-full mb-5 text-xs text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 dark:text-gray-400 focus:outline-none dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400" id="small_size" type="file">
                                            </div>
                                            <div class="dropdown">
                                                <Popper :placement="'bottom-end'" offsetDistance="0" class="align-middle">
                                                    <button type="button" class="btn p-0 rounded-none border-0 shadow-none dropdown-toggle dark:text-white-dark hover:text-primary dark:hover:text-primary">
                                                        <icon-horizontal-dots class="rotate-90 opacity-70" />
                                                    </button>
                                                    <template #content="{ close }">
                                                        <ul @click="close()" class="whitespace-nowrap">
                                                            <li><a @click="editAnswer(answer)" href="javascript:;">Editar</a></li>
                                                            <li><a @click="deleteAnswer(answer.id)" href="javascript:;">Eliminar</a></li>
                                                        </ul>
                                                    </template>
                                                </Popper>
                                            </div>
                                        </div>
                                        <p class="mt-2 text-sm text-red-600 dark:text-red-500"><span class="font-medium">NOTA!</span> El docente deberá calificar esta respuesta</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </ModalLargeXX>

        <!-- Modal de Crear/Editar Examen por Módulo -->
        <ModalLarge
            :show="displayModuleExamModal"
            :onClose="closeModalModuleExam"
            :icon="'/img/examen.png'"
        >
            <template #title>
                {{ moduleExamForm.module_description }}
            </template>
            <template #message>
                {{ moduleExamForm.id ? 'Configurar Examen' : 'Crear Examen' }} del Módulo
            </template>
            <template #content>
                <div class="space-y-6">
                    <!-- Información del Módulo -->
                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="text-sm font-medium text-blue-900 dark:text-blue-100">Curso: {{ props.course.description }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario del Examen -->
                    <div class="space-y-5">
                        <!-- Descripción del Examen -->
                        <div>
                            <InputLabel value="Descripción del Examen" />
                            <textarea
                                v-model="moduleExamForm.description"
                                class="form-textarea"
                                rows="3"
                                placeholder="Ej: Examen final del módulo de introducción..."
                                required
                            ></textarea>
                            <InputError :message="moduleExamForm.errors.description" class="mt-2" />
                        </div>

                        <!-- Duración Máxima y Archivo PDF -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Duración Máxima del Examen -->
                            <div>
                                <InputLabel value="Duración Máxima" />
                                <div class="space-y-3">
                                    <!-- Selector de Horas y Minutos -->
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1">
                                            <label class="text-xs text-gray-600 dark:text-gray-400 font-medium mb-1 block">Horas</label>
                                            <select
                                                v-model.number="durationHours"
                                                @change="updateDurationMinutes"
                                                class="form-select"
                                            >
                                                <option value="0">0 horas</option>
                                                <option v-for="h in 5" :key="h" :value="h">{{ h }} hora{{ h > 1 ? 's' : '' }}</option>
                                            </select>
                                            <InputError :message="moduleExamForm.errors.duration_minutes" class="mt-2" />
                                        </div>
                                        <div class="flex-1">
                                            <label class="text-xs text-gray-600 dark:text-gray-400 font-medium mb-1 block">Minutos</label>
                                            <select
                                                v-model.number="durationMinutes"
                                                @change="updateDurationMinutes"
                                                class="form-select"
                                            >
                                                <option value="0">0 min</option>
                                                <option v-for="m in 59" :key="m" :value="m">{{ m }} min</option>
                                            </select>
                                            <InputError :message="moduleExamForm.errors.description" class="mt-2" />
                                        </div>
                                    </div>
                                    <!-- Visualización del Total -->
                                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-blue-900 dark:text-blue-100">Tiempo total:</span>
                                            <span class="text-sm font-bold text-blue-700 dark:text-blue-300">
                                                {{ formatDuration(moduleExamForm.duration_minutes) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Archivo PDF del Examen Resuelto -->
                            <div>
                                <InputLabel value="Examen Resuelto (PDF)" />

                                <!-- Ayuda -->
                                <div class="text-xs text-gray-600 dark:text-gray-400 font-medium mb-1 block">
                                    Solo se permiten archivos PDF. Máximo 10MB.
                                </div>
                                <div class="space-y-3">
                                    <!-- Input de Archivo -->
                                    <div class="relative">
                                        <input
                                            type="file"
                                            @input="moduleExamForm.answer_key_pdf = $event.target.files[0]"
                                            accept=".pdf"
                                            class="w-full text-sm text-gray-500 dark:text-gray-400
                                                file:mr-4 file:py-2 file:px-4
                                                file:rounded-lg file:border-0
                                                file:text-sm file:font-medium
                                                file:bg-blue-50 file:text-blue-700
                                                hover:file:bg-blue-100
                                                file:cursor-pointer file:transition-colors
                                                dark:file:bg-blue-900/50 dark:file:text-blue-300
                                                dark:hover:file:bg-blue-800/70
                                                border border-gray-200 dark:border-gray-600
                                                rounded-lg cursor-pointer
                                                hover:border-blue-300 dark:hover:border-blue-500"
                                            :class="{ 'border-red-300 dark:border-red-600': moduleExamForm.errors.answer_key_pdf }"
                                        >
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                            <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-5L9 2H4z" clip-rule="evenodd"/>
                                            </svg>
                                        </div>
                                    </div>

                                    <!-- Información del Archivo Actual/Seleccionado -->
                                    <div v-if="moduleExamForm.answer_key_pdf || (moduleExamForm.id && moduleExamForm.file_resolved_name)"
                                         class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg p-3">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-5L9 2H4z" clip-rule="evenodd"/>
                                            </svg>
                                            <span class="text-sm text-gray-700 dark:text-gray-300 font-medium truncate">
                                                {{ typeof moduleExamForm.answer_key_pdf === 'string' ? moduleExamForm.answer_key_pdf.split('/').pop() :
                                                    moduleExamForm.answer_key_pdf?.name || (moduleExamForm.file_resolved_name ?? 'Archivo PDF')
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Fechas y Estado -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Fecha de Inicio -->
                            <div>
                                <InputLabel value="Fecha de Inicio" />
                                <TextInput
                                    type="datetime-local"
                                    v-model="moduleExamForm.date_start"
                                    required
                                />
                                <InputError :message="moduleExamForm.errors.date_start" class="mt-2" />
                            </div>

                            <!-- Fecha de Fin -->
                            <div>
                                <InputLabel value="Fecha de Fin" />
                                <TextInput
                                    type="datetime-local"
                                    v-model="moduleExamForm.date_end"
                                    required
                                />
                                <InputError :message="moduleExamForm.errors.date_end" class="mt-2" />
                            </div>
                        </div>

                        <!-- Intentos y Estado -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Número de Intentos -->
                            <div>
                                <InputLabel value="Número de Intentos" />
                                <TextInput
                                    type="number"
                                    v-model="moduleExamForm.attempts"
                                    min="1"
                                    max="10"
                                    placeholder="1"
                                    required
                                />
                                <InputError :message="moduleExamForm.errors.attempts" class="mt-2" />
                            </div>

                            <!-- Estado -->
                            <div v-if="moduleExamForm.id">
                                <InputLabel value="Estado" />
                                <select v-model="moduleExamForm.status" class="form-select">
                                    <option :value="1">Activo</option>
                                    <option :value="0">Inactivo</option>
                                </select>
                                <InputError :message="moduleExamForm.errors.status" class="mt-2" />
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <template #buttons>
                <div class="flex justify-end gap-3">
                    <button
                        type="button"
                        @click="saveModuleExam"
                        class="btn btn-primary"
                        :disabled="moduleExamForm.processing"
                    >
                        <div v-if="moduleExamForm.processing" class="w-4 h-4 mr-2 animate-spin rounded-full border-2 border-white border-t-transparent"></div>
                        <svg v-else class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M7.707 10.293a1 1 0 10-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L11 11.586V6h5a2 2 0 012 2v7a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2h5v5.586l-1.293-1.293zM9 4a1 1 0 012 0v2H9V4z"/>
                        </svg>
                        {{ moduleExamForm.processing ? 'Guardando...' : (moduleExamForm.id ? 'Actualizar Examen' : 'Crear Examen') }}
                    </button>
                </div>
            </template>
                </ModalLarge>

        <!-- Modal de Crear/Editar Simulacro por Módulo -->
        <ModalLarge
            :show="displayMockExamModal"
            :onClose="closeModalMockExam"
            :icon="'/img/examen.png'"
        >
            <template #title>
                {{ moduleExamForm.module_description }}
            </template>
            <template #message>
                {{ moduleExamForm.id ? 'Configurar Simulacro' : 'Crear Simulacro' }} del Módulo
            </template>
            <template #content>
                <div class="space-y-6">
                    <!-- Información del Módulo con indicador de Simulacro -->
                    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="text-sm font-medium text-amber-900 dark:text-amber-100">Curso: {{ props.course.description }}</p>
                                <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 640 512">
                                            <path d="M256 0C256 68.4 200.4 124 132 132C132 200.4 76.4 256 8 256C76.4 256 132 311.6 132 380C200.4 380 256 435.6 256 504C256 435.6 311.6 380 380 380C380 311.6 435.6 256 504 256C435.6 256 380 200.4 380 132C311.6 132 256 68.4 256 0z"/>
                                        </svg>
                                        Esto es un SIMULACRO — la nota no afecta el promedio del curso
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario del Simulacro -->
                    <div class="space-y-5">
                        <!-- Descripción del Simulacro -->
                        <div>
                            <InputLabel value="Descripción del Simulacro" />
                            <textarea
                                v-model="moduleExamForm.description"
                                class="form-textarea"
                                rows="3"
                                placeholder="Ej: Simulacro del módulo de introducción..."
                                required
                            ></textarea>
                            <InputError :message="moduleExamForm.errors.description" class="mt-2" />
                        </div>

                        <!-- Duración Máxima y Archivo PDF -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Duración Máxima -->
                            <div>
                                <InputLabel value="Duración Máxima" />
                                <div class="space-y-3">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1">
                                            <label class="text-xs text-gray-600 dark:text-gray-400 font-medium mb-1 block">Horas</label>
                                            <select
                                                v-model="durationHours"
                                                class="form-select"
                                            >
                                                <option v-for="h in 12" :key="h-1" :value="h-1">{{ h-1 }}</option>
                                            </select>
                                        </div>
                                        <div class="flex-1">
                                            <label class="text-xs text-gray-600 dark:text-gray-400 font-medium mb-1 block">Minutos</label>
                                            <select
                                                v-model="durationMinutes"
                                                @change="updateDurationMinutes"
                                                class="form-select"
                                            >
                                                <option v-for="m in [0,5,10,15,20,25,30,35,40,45,50,55]" :key="m" :value="m">{{ m }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Duración total: {{ formatDuration(moduleExamForm.duration_minutes) }}
                                    </p>
                                </div>
                                <InputError :message="moduleExamForm.errors.duration_minutes" class="mt-2" />
                            </div>

                            <!-- Archivo PDF -->
                            <div>
                                <InputLabel value="Clave de respuestas (PDF)" />
                                <input
                                    type="file"
                                    @input="moduleExamForm.answer_key_pdf = $event.target.files[0]"
                                    class="form-input file:py-2 file:px-4 file:border-0 file:font-semibold p-0 file:bg-primary/90 ltr:file:mr-5 rtl:file:ml-5 file:text-white file:hover:bg-primary"
                                    accept="application/pdf"
                                />
                                <p v-if="moduleExamForm.answer_key_pdf" class="text-xs text-gray-500 mt-1">
                                    Archivo actual: {{ moduleExamForm.answer_key_pdf }}
                                </p>
                                <InputError :message="moduleExamForm.errors.answer_key_pdf" class="mt-2" />
                            </div>
                        </div>

                        <!-- Fechas y Estado -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Fecha de Inicio -->
                            <div>
                                <InputLabel value="Fecha de Inicio" />
                                <flatPickr
                                    v-model="moduleExamForm.date_start"
                                    :config="dateTime"
                                    class="form-input"
                                    placeholder="Seleccionar fecha..."
                                />
                                <InputError :message="moduleExamForm.errors.date_start" class="mt-2" />
                            </div>

                            <!-- Fecha de Fin -->
                            <div>
                                <InputLabel value="Fecha de Fin" />
                                <flatPickr
                                    v-model="moduleExamForm.date_end"
                                    :config="dateTime"
                                    class="form-input"
                                    placeholder="Seleccionar fecha..."
                                />
                                <InputError :message="moduleExamForm.errors.date_end" class="mt-2" />
                            </div>

                            <!-- Estado -->
                            <div>
                                <InputLabel value="Estado" />
                                <select v-model="moduleExamForm.status" class="form-select">
                                    <option :value="1">Activo</option>
                                    <option :value="0">Inactivo</option>
                                </select>
                                <InputError :message="moduleExamForm.errors.status" class="mt-2" />
                            </div>
                        </div>

                        <!-- Intentos permitidos -->
                        <div>
                            <InputLabel value="Intentos Permitidos" />
                            <select v-model="moduleExamForm.attempts" class="form-select">
                                <option :value="1">1 intento</option>
                                <option :value="2">2 intentos</option>
                                <option :value="3">3 intentos</option>
                                <option :value="4">4 intentos</option>
                                <option :value="0">Ilimitado</option>
                            </select>
                            <InputError :message="moduleExamForm.errors.attempts" class="mt-2" />
                        </div>
                    </div>
                </div>
            </template>

            <template #buttons>
                <SecondaryButton @click="closeModalMockExam" class="mr-2">
                    Cancelar
                </SecondaryButton>
                <PrimaryButton @click="saveMockExam">
                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                    {{ moduleExamForm.id ? 'Actualizar Simulacro' : 'Crear Simulacro' }}
                </PrimaryButton>
            </template>
        </ModalLarge>

        <!-- Modal de Visualización de Video -->
        <ModalLarge :show="displayVideoPreviewModal" :onClose="closeVideoPreviewModal">
            <template #title>
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zM14.553 7.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z"/>
                    </svg>
                    Video
                </div>
            </template>
            <template #message>{{ selectedContent?.description }}</template>
            <template #content>
                <div class="p-4">
                    <div v-if="selectedContent" class="bg-gray-900 rounded-lg overflow-hidden">
                        <div v-html="modifiedContent(selectedContent.content)" class="w-full"></div>
                    </div>
                </div>
            </template>
        </ModalLarge>

        <!-- Modal de Videoconferencia -->
        <ModalLarge :show="displayVideoconferenceModal" :onClose="closeVideoconferenceModal" :icon="'/img/enlace.png'">
            <template #title>
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"/>
                    </svg>
                    Videollamada
                </div>
            </template>
            <template #message>{{ selectedContent?.description }}</template>
            <template #content>
                <div class="p-5 space-y-6">
                    <!-- Código de verificación y Tiempo de validez -->
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <InputLabel value="Código de verificación (Opcional)" />
                            <TextInput
                                v-model="videoconferenceForm.verification_code"
                                class="form-input w-full mt-1"
                                placeholder="Ej: ABC123"
                                maxlength="20"
                            />
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                El alumno deberá ingresar este código para validar su asistencia
                            </p>
                        </div>
                        <div>
                            <InputLabel value="Tiempo de Validez del Enlace" />
                            <select v-model="videoconferenceForm.validity_minutes" class="form-select w-full mt-1">
                                <option v-for="option in validityOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Botón generar enlace -->
                    <div class="flex justify-center">
                        <button
                            @click="generateAttendanceLink"
                            type="button"
                            class="btn btn-primary flex items-center gap-2 px-6"
                            :disabled="isGeneratingLink"
                        >
                            <svg v-if="isGeneratingLink" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <svg v-else class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z" clip-rule="evenodd"/>
                            </svg>
                            {{ isGeneratingLink ? 'Generando...' : 'Generar Enlace de Asistencia' }}
                        </button>
                    </div>

                    <!-- Estado del enlace -->
                    <div v-if="videoconferenceForm.link_code" class="rounded-lg p-4" :class="isLinkExpired() ? 'bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800' : 'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800'">
                        <div class="flex items-center gap-3">
                            <div v-if="isLinkExpired()" class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/50 flex items-center justify-center">
                                <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div v-else class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/50 flex items-center justify-center">
                                <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium" :class="isLinkExpired() ? 'text-red-800 dark:text-red-200' : 'text-green-800 dark:text-green-200'">
                                    {{ isLinkExpired() ? 'Enlace Expirado' : 'Enlace Activo' }}
                                </p>
                                <p class="text-sm" :class="isLinkExpired() ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'">
                                    {{ isLinkExpired() ? 'Genere un nuevo enlace para continuar' : `Válido por: ${getRemainingTime()}` }}
                                </p>
                            </div>
                        </div>
                    </div>

                                        <!-- Enlace de asistencia -->
                    <div>
                        <InputLabel value="Enlace de Asistencia" />
                        <div class="flex gap-2 mt-1">
                            <div class="relative flex-1">
                                <input
                                    type="text"
                                    :value="getAttendanceUrl()"
                                    readonly
                                    class="form-input w-full pr-10 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm"
                                    placeholder="Genere un enlace de asistencia"
                                />
                                <button
                                    @click="copyToClipboard"
                                    :disabled="!videoconferenceForm.link_code"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
                                    :class="{ 'text-green-500': linkCopied, 'text-gray-400 dark:text-gray-500': !linkCopied }"
                                    :title="linkCopied ? 'Copiado' : 'Copiar enlace'"
                                >
                                    <svg v-if="linkCopied" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Información adicional -->
                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-blue-500 dark:text-blue-400 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="text-sm font-medium text-blue-800 dark:text-blue-200">Instrucciones</p>
                                <ul class="text-xs text-blue-700 dark:text-blue-300 mt-1 space-y-1 list-disc list-inside">
                                    <li>Genere el enlace y compártalo con sus alumnos</li>
                                    <li>Los alumnos deberán ingresar su DNI para registrar asistencia</li>
                                    <li>Si configuró un código de verificación, los alumnos también deberán ingresarlo</li>
                                    <li>Una vez expirado, deberá generar un nuevo enlace</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </ModalLarge>
    </AppLayout>
</template>
