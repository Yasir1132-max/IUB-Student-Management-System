/**
 * Client-Side Interactivity (Vanilla JavaScript)
 * Student Management System
 */

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-listing-search]').forEach(function (input) {
        var kind = input.getAttribute('data-listing-search');
        var tree = document.querySelector('[data-listing="' + kind + '"]');
        var noResults = document.querySelector('[data-no-results="' + kind + '"]');
        if (!tree) return;

        input.addEventListener('input', function () {
            var query = input.value.trim().toLocaleLowerCase();
            var visibleCount = 0;
            var groups = Array.from(tree.querySelectorAll(':scope > details.listing-group'));

            groups.forEach(function (group) {
                var groupText = (group.getAttribute('data-search-group') || '').toLocaleLowerCase();
                if (kind === 'sections' || kind === 'semesters') {
                    var sectionRows = Array.from(group.querySelectorAll('[data-search-item]'));
                    var groupMatches = query === '' || groupText.indexOf(query) !== -1;
                    var rowMatches = 0;
                    sectionRows.forEach(function (row) {
                        var matches = query === '' || groupMatches || (row.getAttribute('data-search-item') || '').toLocaleLowerCase().indexOf(query) !== -1;
                        row.hidden = !matches;
                        if (matches) rowMatches++;
                    });
                    group.hidden = query !== '' && !groupMatches && rowMatches === 0;
                    group.open = query !== '' && !group.hidden;
                    if (!group.hidden) visibleCount += rowMatches || 1;
                    return;
                }

                var programMatches = query !== '' && groupText.indexOf(query) !== -1;
                var matchedSemesters = 0;
                var semesterGroups = Array.from(group.querySelectorAll(':scope > .listing-children > details.listing-semester'));
                semesterGroups.forEach(function (semester) {
                    var semesterText = (semester.getAttribute('data-search-group') || '').toLocaleLowerCase();
                    var semesterMatches = query !== '' && semesterText.indexOf(query) !== -1;
                    var rows = Array.from(semester.querySelectorAll('[data-search-item]'));
                    var matchedRows = 0;
                    rows.forEach(function (row) {
                        var itemText = (row.getAttribute('data-search-item') || '').toLocaleLowerCase();
                        var matches = query === '' || programMatches || semesterMatches || itemText.indexOf(query) !== -1;
                        row.hidden = !matches;
                        if (matches) matchedRows++;
                    });
                    semester.hidden = query !== '' && !programMatches && !semesterMatches && matchedRows === 0;
                    semester.open = query !== '' && !semester.hidden;
                    if (!semester.hidden) {
                        matchedSemesters++;
                        visibleCount += matchedRows || 1;
                    }
                });
                group.hidden = query !== '' && matchedSemesters === 0;
                group.open = query !== '' && !group.hidden;
            });

            if (noResults) noResults.hidden = query === '' || visibleCount > 0;
        });
    });

    // 1. Password Show / Hide Toggle on Login Page
    var toggleBtn = document.getElementById('togglePassword');
    var passwordInput = document.getElementById('password');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function () {
            var isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    }

    // 2. Client-Side Login Form Validation (FR002)
    var loginForm = document.getElementById('loginForm');
    var emailInput = document.getElementById('email');
    var clientError = document.getElementById('loginClientError');

    if (loginForm && emailInput && passwordInput && clientError) {
        loginForm.addEventListener('submit', function (event) {
            var emailVal = emailInput.value.trim();
            var passwordVal = passwordInput.value;

            if (emailVal === '' || passwordVal === '') {
                event.preventDefault();
                clientError.textContent = 'Please enter both your email address and password.';
                clientError.hidden = false;
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                event.preventDefault();
                clientError.textContent = 'Please enter a valid email address.';
                clientError.hidden = false;
                return;
            }

            clientError.hidden = true;
        });
    }

    // 3. Role-Specific Fields Toggle & Validation on Register User Form (FR001)
    var roleSelect = document.getElementById('role');
    var studentFields = document.getElementById('studentFields');
    var departmentTypeSelect = document.getElementById('department_type');
    var departmentOtherGroup = document.getElementById('departmentOtherGroup');
    var departmentOtherInput = document.getElementById('department_other');
    var registerForm = document.getElementById('registerUserForm');
    var registerError = document.getElementById('registerClientError');

    if (roleSelect && studentFields) {
        var syncRoleFields = function (clearStudentFields) {
            var isStudent = roleSelect.value === 'Student';
            if (!isStudent && clearStudentFields) {
                studentFields.querySelectorAll('input, select, textarea').forEach(function (field) {
                    field.value = '';
                });
            }
            studentFields.style.display = isStudent ? 'grid' : 'none';
            if (departmentTypeSelect) departmentTypeSelect.required = !isStudent;
            if (departmentOtherInput) departmentOtherInput.required = !isStudent && departmentTypeSelect.value === 'Other';
        };

        roleSelect.addEventListener('change', function () { syncRoleFields(true); });
        syncRoleFields(false);
    }

    if (departmentTypeSelect && departmentOtherGroup && departmentOtherInput) {
        var syncDepartmentOther = function () {
            var isOther = departmentTypeSelect.value === 'Other';
            departmentOtherGroup.hidden = !isOther;
            var isStudent = roleSelect && roleSelect.value === 'Student';
            departmentOtherInput.required = isOther && !isStudent;
            if (!isOther) departmentOtherInput.value = '';
        };
        departmentTypeSelect.addEventListener('change', syncDepartmentOther);
        if (roleSelect) {
            roleSelect.addEventListener('change', syncDepartmentOther);
        }
        syncDepartmentOther();
    }

    if (registerForm && registerError) {
        registerForm.addEventListener('submit', function (event) {
            var fullName = (document.getElementById('full_name').value || '').trim();
            var email = (document.getElementById('email').value || '').trim();
            var password = document.getElementById('reg_password').value || '';
            var role = document.getElementById('role').value;
            var phone = (document.getElementById('phone').value || '').trim();
            var address = (document.getElementById('address').value || '').trim();
            var message = '';

            if (fullName === '') {
                message = 'Full Name is required.';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                message = 'Please enter a valid email address.';
            } else if (password.length < 8 || !/[0-9]/.test(password)) {
                message = 'Password must be at least 8 characters long and include at least one number.';
            } else if (!/^[0-9]{11}$/.test(phone)) {
                message = 'Phone Number must be exactly 11 digits.';
            } else if (address === '') {
                message = 'Address is required.';
            } else if (role === 'Student') {
                var progSel = document.getElementById('stu_program_id');
                var semSel = document.getElementById('stu_semester_id');
                var secSel = document.getElementById('stu_section_id');
                var rollInp = document.getElementById('roll_number');
                var classInp = document.getElementById('class');

                if (progSel && semSel && secSel && rollInp) {
                    if (!progSel.value || !semSel.value || !secSel.value || (rollInp.value || '').trim() === '') {
                        message = 'Please select Program, Semester, Section, and enter a Roll Number.';
                    }
                } else if (classInp && (classInp.value || '').trim() === '') {
                    message = 'Class / Section is required for a Student.';
                }
            } else if (role === 'Teacher' && (!departmentTypeSelect || !departmentTypeSelect.value || (departmentTypeSelect.value === 'Other' && (!departmentOtherInput || !departmentOtherInput.value.trim())))) {
                message = 'Department is required for a Teacher.';
            }

            if (message !== '') {
                event.preventDefault();
                registerError.textContent = message;
                registerError.hidden = false;
            } else {
                registerError.hidden = true;
            }
        });
    }

    // 4. Client-Side Marks Validation on Grade Form (FR004)
    var gradeForm = document.getElementById('gradeForm');
    var gradeError = document.getElementById('gradeClientError');

    if (gradeForm && gradeError) {
        gradeForm.addEventListener('submit', function (event) {
            var studentSelect = document.getElementById('student_id');
            var marksInput = document.getElementById('marks');
            var marksVal = (marksInput.value || '').trim();
            var message = '';

            if (studentSelect && studentSelect.value === '') {
                message = 'Please select a student.';
            } else if (!/^\d+$/.test(marksVal) || parseInt(marksVal, 10) < 0 || parseInt(marksVal, 10) > 100) {
                message = 'Marks must be a whole number between 0 and 100.';
            }

            if (message !== '') {
                event.preventDefault();
                gradeError.textContent = message;
                gradeError.hidden = false;
            } else {
                gradeError.hidden = true;
            }
        });
    }

    // 5. Client-Side Validation on Edit Student & Edit Teacher Forms (Admin)
    var bindEditAccountValidation = function (formId, errorId, extraFieldId, extraLabel) {
        var form = document.getElementById(formId);
        var errorEl = document.getElementById(errorId);
        if (!form || !errorEl) {
            return;
        }

        form.addEventListener('submit', function (event) {
            var fullName = (document.getElementById('full_name').value || '').trim();
            var email = (document.getElementById('email').value || '').trim();
            var password = document.getElementById('edit_password').value || '';
            var phone = (document.getElementById('phone').value || '').trim();
            var address = (document.getElementById('address').value || '').trim();
            var message = '';

            if (fullName === '') {
                message = 'Full Name is required.';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                message = 'Please enter a valid email address.';
            } else if (password !== '' && (password.length < 8 || !/[0-9]/.test(password))) {
                message = 'New password must be at least 8 characters long and include at least one number.';
            } else if (!/^[0-9]{11}$/.test(phone)) {
                message = 'Phone Number must be exactly 11 digits.';
            } else if (address === '') {
                message = 'Address is required.';
            } else if (extraFieldId) {
                var extraEl = document.getElementById(extraFieldId);
                if (extraEl && (extraEl.value || '').trim() === '') {
                    message = extraLabel + ' is required.';
                }
            } else if (formId === 'editTeacherForm') {
                var department = document.getElementById('department_type');
                var otherDepartment = document.getElementById('department_other');
                if (!department || !department.value || (department.value === 'Other' && (!otherDepartment || !otherDepartment.value.trim()))) {
                    message = 'Department is required.';
                }
            }

            if (message !== '') {
                event.preventDefault();
                errorEl.textContent = message;
                errorEl.hidden = false;
            } else {
                errorEl.hidden = true;
            }
        });
    };

    bindEditAccountValidation('editStudentForm', 'editStudentClientError', null, '');
    bindEditAccountValidation('editTeacherForm', 'editTeacherClientError', null, '');

    // 6. Dependent Academic Dropdowns (Program -> Semester -> Section -> Subject)
    var academicForms = document.querySelectorAll('form[data-academic-form]');

    var populateSelect = function (selectEl, items, valueKey, labelKey, placeholder) {
        if (!selectEl) {
            return;
        }
        selectEl.innerHTML = '';
        var defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = placeholder;
        selectEl.appendChild(defaultOpt);

        items.forEach(function (item) {
            var opt = document.createElement('option');
            opt.value = item[valueKey];
            opt.textContent = item[labelKey];
            selectEl.appendChild(opt);
        });
    };

    academicForms.forEach(function (form) {
        var progSel = form.querySelector('.academic-program-select');
        var semSel = form.querySelector('.academic-semester-select');
        var secSel = form.querySelector('.academic-section-select');
        var subSel = form.querySelector('.academic-subject-select');

        if (!progSel || !semSel) {
            return;
        }

        var semPlaceholder = semSel.options.length > 0 ? semSel.options[0].textContent : '-- Select Semester --';
        var secPlaceholder = (secSel && secSel.options.length > 0) ? secSel.options[0].textContent : '-- Select Section --';
        var subPlaceholder = (subSel && subSel.options.length > 0) ? subSel.options[0].textContent : '-- Select Subject --';

        var fetchOptions = function (pid, semid, secid, callback) {
            var url = 'index.php?page=academic_options'
                    + '&program_id=' + encodeURIComponent(pid || 0)
                    + '&semester_id=' + encodeURIComponent(semid || 0)
                    + '&section_id=' + encodeURIComponent(secid || 0);
            fetch(url, { credentials: 'same-origin' })
                .then(function (resp) { return resp.json(); })
                .then(callback)
                .catch(function () {});
        };

        progSel.addEventListener('change', function () {
            var pid = progSel.value;
            populateSelect(semSel, [], 'semester_id', 'semester_name', semPlaceholder);
            if (secSel) populateSelect(secSel, [], 'section_id', 'section_name', secPlaceholder);
            if (subSel) populateSelect(subSel, [], 'subject_id', 'subject_name', subPlaceholder);
            if (!pid) return;

            fetchOptions(pid, 0, 0, function (data) {
                populateSelect(semSel, data.semesters || [], 'semester_id', 'semester_name', semPlaceholder);
                if (subSel && form.getAttribute('data-academic-form') === 'admin') {
                    populateSelect(subSel, data.subjects || [], 'subject_id', 'subject_name', subPlaceholder);
                }
            });
        });

        semSel.addEventListener('change', function () {
            var pid = progSel.value;
            var semid = semSel.value;
            if (secSel) populateSelect(secSel, [], 'section_id', 'section_name', secPlaceholder);
            if (subSel) populateSelect(subSel, [], 'subject_id', 'subject_name', subPlaceholder);
            if (!pid || !semid) return;

            fetchOptions(pid, semid, 0, function (data) {
                if (secSel) populateSelect(secSel, data.sections || [], 'section_id', 'section_name', secPlaceholder);
                if (subSel && form.getAttribute('data-academic-form') === 'admin') {
                    populateSelect(subSel, data.subjects || [], 'subject_id', 'subject_name', subPlaceholder);
                }
            });
        });

        if (secSel && subSel && form.getAttribute('data-academic-form') === 'teacher') {
            secSel.addEventListener('change', function () {
                var pid = progSel.value;
                var semid = semSel.value;
                var secid = secSel.value;
                populateSelect(subSel, [], 'subject_id', 'subject_name', subPlaceholder);
                if (!pid || !semid || !secid) return;

                fetchOptions(pid, semid, secid, function (data) {
                    populateSelect(subSel, data.subjects || [], 'subject_id', 'subject_name', subPlaceholder);
                });
            });
        }
    });

    // 7. Dynamic Bulk Section & Subject Rows
    var initBulkRows = function (containerId, addBtnId, formId, errorId, buildRowHtml) {
        var container = document.getElementById(containerId);
        var addBtn = document.getElementById(addBtnId);
        var form = document.getElementById(formId);
        var errorEl = document.getElementById(errorId);

        if (!container || !addBtn) {
            return;
        }

        var refreshRemoveButtons = function () {
            var rows = container.querySelectorAll('.bulk-row');
            rows.forEach(function (row) {
                var btn = row.querySelector('.remove-bulk-row');
                if (btn) {
                    btn.disabled = rows.length <= 1;
                }
            });
        };

        addBtn.addEventListener('click', function () {
            var wrapper = document.createElement('div');
            wrapper.innerHTML = buildRowHtml();
            var newRow = wrapper.firstElementChild;
            container.appendChild(newRow);
            refreshRemoveButtons();
            var firstInput = newRow.querySelector('input');
            if (firstInput) {
                firstInput.focus();
            }
        });

        container.addEventListener('click', function (event) {
            if (!event.target.classList.contains('remove-bulk-row')) {
                return;
            }
            var rows = container.querySelectorAll('.bulk-row');
            if (rows.length <= 1) {
                return;
            }
            var row = event.target.closest('.bulk-row');
            if (row) {
                row.remove();
                refreshRemoveButtons();
            }
        });

        if (form && errorEl) {
            form.addEventListener('submit', function (event) {
                var progSel = form.querySelector('.academic-program-select');
                var semSel = form.querySelector('.academic-semester-select');
                var nameInputs = container.querySelectorAll('input[name="section_names[]"], input[name="subject_names[]"]');
                var seen = {};
                var message = '';

                if (progSel && !progSel.value) {
                    message = 'Please select a Program.';
                } else if (semSel && !semSel.value) {
                    message = 'Please select a Semester.';
                } else {
                    for (var i = 0; i < nameInputs.length; i++) {
                        var val = (nameInputs[i].value || '').trim();
                        if (val === '') {
                            message = 'All rows must be filled in. Remove unused rows before saving.';
                            break;
                        }
                        var lower = val.toLowerCase();
                        if (seen[lower]) {
                            message = 'Duplicate entry in form: "' + val + '".';
                            break;
                        }
                        seen[lower] = true;
                    }
                }

                if (message !== '') {
                    event.preventDefault();
                    errorEl.textContent = message;
                    errorEl.hidden = false;
                } else {
                    errorEl.hidden = true;
                }
            });
        }

        refreshRemoveButtons();
    };

    initBulkRows(
        'bulkSectionRows',
        'addSectionRowBtn',
        'bulkSectionsForm',
        'bulkSectionClientError',
        function () {
            return '<div class="bulk-row">'
                 + '<input type="text" name="section_names[]" class="form-control" placeholder="Section Name (e.g. C)" required>'
                 + '<button type="button" class="btn-danger btn-sm remove-bulk-row">Remove</button>'
                 + '</div>';
        }
    );

    initBulkRows(
        'bulkSubjectRows',
        'addSubjectRowBtn',
        'bulkSubjectsForm',
        'bulkSubjectClientError',
        function () {
            return '<div class="bulk-row bulk-row-subject">'
                 + '<input type="text" name="subject_names[]" class="form-control" placeholder="Subject Name" required>'
                 + '<input type="text" name="subject_codes[]" class="form-control bulk-code-input" placeholder="Code (Optional)">'
                 + '<button type="button" class="btn-danger btn-sm remove-bulk-row">Remove</button>'
                 + '</div>';
        }
    );

    // 8. Confirmation Dialogs for Destructive Delete Actions
    var deleteForms = document.querySelectorAll('.delete-confirm-form');
    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var confirmText = form.getAttribute('data-confirm') || 'Are you sure you want to delete this record?';
            if (!window.confirm(confirmText)) {
                event.preventDefault();
            }
        });
    });

    // 9. Responsive Sidebar Drawer Toggle
    var sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    var sidebarBackdrop = document.getElementById('sidebarBackdrop');
    var appSidebar = document.getElementById('appSidebar');

    function setSidebarOpen(isOpen) {
        if (!document.body) {
            return;
        }
        document.body.classList.toggle('sidebar-open', isOpen);
        if (sidebarToggleBtn) {
            sidebarToggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    if (sidebarToggleBtn && appSidebar) {
        sidebarToggleBtn.addEventListener('click', function () {
            var isOpen = document.body.classList.contains('sidebar-open');
            setSidebarOpen(!isOpen);
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', function () {
            setSidebarOpen(false);
        });
    }

    if (appSidebar) {
        appSidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 960) {
                    setSidebarOpen(false);
                }
            });
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
            setSidebarOpen(false);
        }
    });
});
