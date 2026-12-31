<?php

return [
    'dynamic' => [
        'last_payment_date' => '您最近一次付款日期是 :date。',
        'last_payment_date_none' => '您还没有付款记录。',
        'appointment_history' => '您最近的预约：
:list',
        'appointment_history_none' => '您还没有预约。',
        'last_prescription' => '您最近的处方（:date）：:items',
        'last_prescription_none' => '您没有处方。',
        'last_lab_result' => '您最近的检验结果：:test — :result（:date）',
        'last_lab_result_none' => '您没有检验结果。',
        'total_paid' => '到目前为止，您共支付了 :amount ₺。',
        'my_doctors' => '您就诊过的医生：:list',
        'my_doctors_none' => '您还没有与任何医生预约过。',
        'week_appointments' => '您本周有 :count 个预约。',
        'total_patients' => '您共接诊过 :count 位不同的患者。',
        'completion_rate' => '您的预约中有 :rate% 已完成。',
        'monthly_revenue' => '本月总收入：:amount ₺。',
        'top_doctor' => '预约最多的医生：Dr. :name（:count 次预约）。',
        'top_doctor_none' => '预约数据还不够。',
        'new_patients_week' => '本周新注册了 :count 位患者。',
        'next_appointment' => '您的下一次预约是 :date :time，医生为 Dr. :doctor。',
        'next_appointment_none' => '您没有即将到来的预约。',
        'appointment_count' => '您共有 :count 个预约。',
        'pending_invoice' => '您有 :count 张未支付的账单。请在“我的就诊记录”页面中，点击相应就诊旁的“支付”按钮支付。',
        'pending_invoice_none' => '您没有未支付的账单。',
        'today_appointments' => '您今天有 :count 个预约。',
        'next_appointment_doctor' => '您的下一次预约是 :date :time，患者为 :patient。',
        'system_overview' => '系统目前有 :patients 位患者、:doctors 位医生和 :pending 个待处理预约。',
    ],
    'dynamic_triggers' => [
        'last_payment_date' => [
            0 => 'when did i last pay',
            1 => 'my last payment date',
            2 => 'when did i pay',
        ],
        'appointment_history' => [
            0 => 'appointment history',
            1 => 'past appointments',
            2 => 'previous appointments',
        ],
        'last_prescription' => [
            0 => 'last prescription',
            1 => 'most recent prescription',
            2 => 'latest prescription',
        ],
        'last_lab_result' => [
            0 => 'last lab result',
            1 => 'most recent lab result',
            2 => 'latest test result',
        ],
        'total_paid' => [
            0 => 'how much have i paid',
            1 => 'total paid',
            2 => 'total payments',
        ],
        'my_doctors' => [
            0 => 'which doctors have i seen',
            1 => 'my doctors',
        ],
        'week_appointments' => [
            0 => 'appointments this week',
            1 => 'weekly appointment count',
        ],
        'total_patients' => [
            0 => 'how many patients have i seen',
            1 => 'total patient count',
        ],
        'completion_rate' => [
            0 => 'my completion rate',
            1 => 'appointment completion percentage',
        ],
        'monthly_revenue' => [
            0 => 'revenue this month',
            1 => 'monthly revenue',
            2 => 'earnings this month',
        ],
        'top_doctor' => [
            0 => 'most popular doctor',
            1 => 'most booked doctor',
        ],
        'new_patients_week' => [
            0 => 'new patients this week',
            1 => 'new registrations this week',
        ],
        'next_appointment' => [
            0 => 'next appointment',
            1 => 'when is my appointment',
            2 => 'upcoming appointment',
        ],
        'appointment_count' => [
            0 => 'how many appointments',
            1 => 'appointment count',
            2 => 'total appointments',
        ],
        'pending_invoice' => [
            0 => 'unpaid invoice',
            1 => 'do i owe',
            2 => 'outstanding bill',
        ],
        'today_appointments' => [
            0 => 'appointments today',
            1 => 'how many patients today',
            2 => 'today\'s schedule',
        ],
        'next_appointment_doctor' => [
            0 => 'next patient',
            1 => 'who is next',
            2 => 'next appointment',
        ],
        'system_overview' => [
            0 => 'how many patients',
            1 => 'system overview',
            2 => 'how many doctors',
        ],
    ],
    'title' => 'HealthDesk 助手',
    'placeholder' => '请输入问题...',
    'greeting' => '您好！我可以回答有关预约、处方、检验结果、医生日程、管理操作等方面的问题。',
    'fallback' => '我没有找到直接的答案。您可以问问有关预约、处方、检验结果、密码、账单、健康档案、语言设置、医生日程或管理操作的问题。',
    'send' => 'Send',
    'typing' => 'Typing...',
    'faqs' => [
        0 => [
            'keywords' => [
                0 => 'book appointment',
                1 => 'how to book',
                2 => 'make an appointment',
                3 => 'new appointment',
                4 => '预约医生',
                5 => '怎么预约',
                6 => '我想预约',
                7 => '新建预约',
                8 => '如何预约',
                9 => '怎样预约',
                10 => '我要预约',
                11 => '预约流程',
                12 => '挂号',
            ],
            'answer' => '预约步骤如下：
1. 点击左侧菜单中的“预约挂号”。
2. 先选择科室（专业方向）。
3. 选择该科室的一位医生。
4. 先选日期，再选时间。任何一步都可以点击“返回”返回上一步。
5. 点击“预约挂号”按钮确认。
预约提交后会自动确认，并在控制台中显示为“已确认”。',
        ],
        1 => [
            'keywords' => [
                0 => 'cancel appointment',
                1 => 'cancel',
                2 => '取消预约',
                3 => '我想取消',
                4 => '撤销预约',
                5 => '怎么取消',
                6 => '如何取消',
                7 => '取消我的预约',
                8 => '退约',
            ],
            'answer' => '取消预约的方法：
1. 进入控制台。
2. 找到要取消的预约卡片。
3. 点击该卡片上的“取消预约”。
取消会立即生效，并通知您的医生。已完成的预约无法取消。',
        ],
        2 => [
            'keywords' => [
                0 => 'appointment status',
                1 => 'what does pending mean',
                2 => 'what does confirmed mean',
                3 => 'status meaning',
                4 => '预约状态',
                5 => '状态是什么意思',
                6 => '待确认是什么意思',
            ],
            'answer' => '预约状态含义如下：
• 已确认：预约已创建并确定，按约定时间到诊所即可。
• 已完成：就诊已完成，可能已添加处方、账单或检验结果。
• 已取消：预约已取消，不再有效。
• 未到诊：患者未到诊；此时 7 天内无法再次预约。
• 待确认：仅见于旧记录，表示该预约曾在等待确认。',
        ],
        3 => [
            'keywords' => [
                0 => 'prescription',
                1 => 'medication',
                2 => 'my medicine',
                3 => '处方',
                4 => '我的药',
                5 => '用药',
            ],
            'answer' => '查看处方有两种方式：
1. 在控制台中点击相应的预约卡片。
2. 或在侧边栏进入“病历记录”，查看您所有处方的完整列表。
每张处方都会显示药品名称、剂量和用法说明。',
        ],
        4 => [
            'keywords' => [
                0 => 'lab result',
                1 => 'test result',
                2 => 'laboratory',
                3 => '检验结果',
                4 => '化验结果',
                5 => '查看检查结果',
                6 => '检查结果',
            ],
            'answer' => '查看检验结果：
1. 在侧边栏进入“病历记录”。
2. 查看按日期排序的“我的化验结果”部分。
医生添加后结果会自动显示；部分结果还附有可下载的 PDF 报告。',
        ],
        5 => [
            'keywords' => [
                0 => 'forgot password',
                1 => 'reset password',
                2 => '忘记密码',
                3 => '重置密码',
                4 => '找回密码',
                5 => '忘了密码',
                6 => '密码忘了',
                7 => '密码找回',
            ],
            'answer' => '重置密码：
1. 在登录页面点击“忘记密码？”。
2. 输入您注册时使用的邮箱。
3. 点击邮件中的链接并设置新密码。
如果没有收到邮件，请检查垃圾邮件文件夹。',
        ],
        6 => [
            'keywords' => [
                0 => 'profile',
                1 => 'update my info',
                2 => 'edit profile',
                3 => '个人资料',
                4 => '修改资料',
                5 => '编辑资料',
            ],
            'answer' => '更新常规资料（姓名、电话、地址）：
1. 点击右上角的头像图标。
2. 在菜单中选择“个人资料”。
3. 修改后保存。
健康信息请改用单独的“健康档案”页面。',
        ],
        7 => [
            'keywords' => [
                0 => 'health profile',
                1 => 'blood type',
                2 => 'allergy',
                3 => 'chronic condition',
                4 => '健康档案',
                5 => '血型',
                6 => '过敏',
                7 => '慢性病',
            ],
            'answer' => '在健康档案中，您可以填写血型、身高体重、慢性病和过敏史、当前用药、既往手术、家族病史以及紧急联系人。请在侧边栏进入“健康档案”，填写表单并保存。这有助于医生更准确地评估您的情况。',
        ],
        8 => [
            'keywords' => [
                0 => 'invoice',
                1 => 'payment',
                2 => 'bill',
                3 => '账单',
                4 => '付款',
                5 => '支付',
                6 => '费用',
                7 => '怎么付款',
                8 => '如何付款',
                9 => '缴费',
            ],
            'answer' => '预约完成后，系统会根据医生的诊费自动生成账单。您可以在这里查看账单和付款状态：
• 在“我的就诊记录”页面，每次就诊旁会显示“已付款”标签或“支付”按钮。
• 在“病历记录”页面的“我的账单”栏目中，列出您的全部账单。
点击“支付”会打开付款页面，您可以看到总金额、已参加 SGK 时由 SGK 承担的部分以及您需要支付的金额，并可使用银行卡在线支付。收到付款后会通过电子邮件通知您。',
        ],
        9 => [
            'keywords' => [
                0 => 'which doctor',
                1 => 'which specialty',
                2 => 'my complaint',
                3 => 'what should i do',
                4 => 'quick assessment',
                5 => '快速评估',
                6 => '挂哪个科',
                7 => '看哪个科',
                8 => '我的症状',
                9 => '哪个科',
                10 => '哪个科室',
                11 => '去哪个科',
                12 => '哪个医生',
            ],
            'answer' => '如果您不确定应该挂哪个科，可以使用“快速评估”：
1. 点击左侧菜单中的“快速评估”。
2. 选择不适类别：胸痛／胸闷, 腹痛, 头痛／神经系统症状, 腰痛／背痛, 一般／不明确的症状, 儿童健康（0-18岁）, 眼部不适, 皮肤不适, 耳鼻喉不适。
3. 回答该类别的是/否问题。
4. 说明不适持续的时间和严重程度。
5. 查看推荐科室、紧急程度、“您现在应该做什么”的建议，以及该科室的医生。
如果您对某些严重症状回答“是”（例如胸痛放射至手臂，或突然视力丧失），无论其他回答如何，结果都会显示为危急。结果会被保存，与您有共同预约的医生可以查看。这不是医学诊断，仅供就诊指引。',
        ],
        10 => [
            'keywords' => [
                0 => 'change language',
                1 => 'switch language',
                2 => 'language settings',
                3 => '切换语言',
                4 => '更改语言',
                5 => '换语言',
                6 => '切换',
                7 => '改语言',
                8 => '换成英文',
                9 => '换成日文',
            ],
            'answer' => '要更改应用语言，请点击右上角的语言选择器，在土耳其语、英语、德语、法语、俄语、阿拉伯语、西班牙语、意大利语、中文和日语中选择。您的选择会自动保存，并应用于整个应用。',
        ],
        11 => [
            'keywords' => [
                0 => 'our doctors',
                1 => 'doctor list',
                2 => 'find a doctor',
                3 => 'search doctor',
                4 => '医生列表',
                5 => '找医生',
                6 => '我们的医生',
                7 => '有哪些医生',
                8 => '医生名单',
            ],
            'answer' => '要查看全部医生，请在侧边栏进入“我们的医生”。您可以看到每位医生的专业，并直接从那里去预约。',
        ],
        12 => [
            'keywords' => [
                0 => 'medical records',
                1 => 'my records',
                2 => 'health history',
                3 => '病历',
                4 => '健康记录',
                5 => '我的病历',
            ],
            'answer' => '“病历记录”页面分为三个部分：处方、“我的化验结果”和“我的账单”，您的全部健康记录集中在一处。有新记录时，页面旁边会出现通知角标。',
        ],
        13 => [
            'keywords' => [
                0 => 'notification',
                1 => 'badge',
                2 => 'what does the number mean',
                3 => '通知',
                4 => '橙色数字',
                5 => '数字是什么意思',
            ],
            'answer' => '侧边栏“病历记录”旁的橙色数字角标，表示您尚未查看的新处方、检验结果或账单的数量。打开该页面后数字会更新。',
        ],
        14 => [
            'keywords' => [
                0 => 'calendar',
                1 => 'add availability',
                2 => 'working hours',
                3 => 'doctor schedule',
                4 => '周日历',
                5 => '本周预约',
                6 => '工作时间',
                7 => '医生日程',
            ],
            'answer' => '医生不能自行设置工作时间，时间由诊所统一固定，因此无需添加出诊时间。查看您的预约：
1. 点击左侧菜单中的“每周日程”。
2. 使用顶部的“上一周”和“下一周”按钮切换周次。
3. 点击某个预约即可打开患者病历。
今天的预约显示在页面顶部的“今日日程”区域。',
        ],
        15 => [
            'keywords' => [
                0 => 'patient history',
                1 => 'patient details',
                2 => 'summarize with ai',
                3 => 'ai summary',
                4 => '患者病历',
                5 => 'ai摘要',
                6 => 'ai总结',
            ],
            'answer' => '作为医生，如需查看患者的详细病历，请在预约列表中点击其姓名。页面会显示预约记录和检验结果。点击页面顶部卡片中的“AI 生成摘要”按钮，即可自动生成包含预约次数、已开药物和近期检验结果的摘要。',
        ],
        16 => [
            'keywords' => [
                0 => 'write prescription',
                1 => 'create prescription',
                2 => '开处方',
                3 => '写处方',
                4 => '创建处方',
            ],
            'answer' => '为患者开处方：打开相应预约的详情页，使用“开处方”。填写药品名称、剂量和用法说明，然后保存。',
        ],
        17 => [
            'keywords' => [
                0 => 'add lab result',
                1 => 'enter test result',
                2 => '录入检验结果',
                3 => '添加检验结果',
                4 => '输入化验结果',
            ],
            'answer' => '为患者添加检验结果：进入相应预约的详情页，选择“检验结果”。填写检验名称、结果和日期。系统会自动生成 PDF 报告，并对患者可见。',
        ],
        18 => [
            'keywords' => [
                0 => 'add patient',
                1 => 'new patient',
                2 => '添加患者',
                3 => '新增患者',
                4 => '新患者',
            ],
            'answer' => '在管理后台创建新的患者记录：进入侧边栏的“患者”，点击“+ 添加患者”。填写姓名、邮箱、身份证件号码、出生日期、电话和一个临时密码即可完成。',
        ],
        19 => [
            'keywords' => [
                0 => 'add doctor',
                1 => 'new doctor',
                2 => '添加医生',
                3 => '新增医生',
                4 => '新医生',
            ],
            'answer' => '在管理后台创建新的医生记录：进入侧边栏的“医生”，点击“+ 添加医生”。填写姓名、邮箱、专业和一个临时密码即可完成。',
        ],
        20 => [
            'keywords' => [
                0 => 'mark invoice paid',
                1 => 'mark as paid',
                2 => 'admin invoice',
                3 => '标记账单已付',
                4 => '标记为已付款',
                5 => '账单已付款',
            ],
            'answer' => '在管理后台进入“预约”，找到相应预约的账单列，点击“标记为已付款”。账单状态会随之更新，患者也会看到。',
        ],
        21 => [
            'keywords' => [
                0 => 'logout',
                1 => 'sign out',
                2 => 'log out',
                3 => '退出登录',
                4 => '注销',
                5 => '登出',
                6 => '退出',
                7 => '退出账号',
                8 => '退出系统',
            ],
            'answer' => '退出账户：点击右上角的个人菜单，在列表中选择“退出登录”。',
        ],
        22 => [
            'keywords' => [
                0 => 'what is healthdesk',
                1 => 'about this site',
                2 => 'what is this for',
                3 => 'healthdesk是什么',
                4 => '这是什么网站',
                5 => '有什么用',
            ],
            'answer' => 'HealthDesk 是一个医院管理平台：患者可以预约并查看处方和检验结果，医生可以管理患者诊疗，管理员可以管理患者和医生记录以及预约。',
        ],
        23 => [
            'keywords' => [
                0 => '你好',
                1 => '早上好',
                2 => '晚上好',
            ],
            'answer' => '你好！我能帮您什么？您可以询问预约、处方、化验结果、健康档案等相关问题。',
        ],
        24 => [
            'keywords' => [
                0 => '你好吗',
                1 => '最近怎么样',
            ],
            'answer' => '我很好，谢谢！随时准备回答您的问题。有什么可以帮您？',
        ],
        25 => [
            'keywords' => [
                0 => '谢谢',
                1 => '非常感谢',
            ],
            'answer' => '不客气！如有其他问题请随时告诉我。',
        ],
        26 => [
            'keywords' => [
                0 => '再见',
                1 => '回头见',
            ],
            'answer' => '再见！祝您有美好的一天。',
        ],
        27 => [
            'keywords' => [
                0 => '你是谁',
                1 => '你是机器人吗',
                2 => '你是AI吗',
            ],
            'answer' => '我是 HealthDesk 的数字助手——不是真人，但我会尽力回答您关于预约、健康记录和系统的问题。',
        ],
        28 => [
            'keywords' => [
                0 => '删除我的账户',
                1 => '注销账户',
            ],
            'answer' => '患者可以在“个人资料”页面的删除账户部分自行删除账户。如果您有即将到来的预约，可能需要先取消。医生和工作人员的账户由管理员关闭。',
        ],
        29 => [
            'keywords' => [
                0 => '更改我的邮箱',
                1 => '更新邮箱',
            ],
            'answer' => '您可以在右上角的个人资料菜单中更新邮箱——进入"个人资料"，编辑信息并保存。',
        ],
        30 => [
            'keywords' => [
                0 => '我的数据安全吗',
                1 => '数据安全',
                2 => '隐私政策',
            ],
            'answer' => '您的数据受到保护，仅限为您治疗的授权人员访问。详情请查看主页底部的隐私政策页面。',
        ],
        31 => [
            'keywords' => [
                0 => '紧急情况',
                1 => '救护车',
                2 => '心脏病发作',
                3 => '无法呼吸',
                4 => '失去意识',
                5 => '中毒',
                6 => '大出血',
            ],
            'answer' => '这听起来像是紧急情况。请立即拨打急救电话（120/112）或前往最近的急诊室。此助手无法处理紧急情况，仅能回答关于应用程序的问题。',
        ],
        32 => [
            'keywords' => [
                0 => '我很害怕',
                1 => '我很担心',
                2 => '我很焦虑',
                3 => '我很紧张',
                4 => '我压力很大',
            ],
            'answer' => '有这种感觉很正常——健康方面的担忧每个人都会有。与医生坦诚沟通有助于缓解您的担忧。建议您在就诊前把想问的问题记下来。',
        ],
        33 => [
            'keywords' => [
                0 => '你没帮到我',
                1 => '太糟糕了',
                2 => '你没用',
                3 => '你不理解我',
            ],
            'answer' => '很抱歉没能给您满意的答案。您能换个说法再问一次吗？如果我仍然无法帮助您，建议直接联系 HealthDesk 支持团队。',
        ],
        34 => [
            'keywords' => [
                0 => '你真棒',
                1 => '你帮了大忙',
                2 => '你太厉害了',
                3 => '你太优秀了',
            ],
            'answer' => '非常感谢，这让我很开心！如果还有其他需要帮助的，请告诉我。',
        ],
        35 => [
            'keywords' => [
                0 => '是收费的吗',
                1 => '要花多少钱',
                2 => '我需要付费吗',
                3 => '使用是免费的吗',
            ],
            'answer' => '使用 HealthDesk 平台（预约、查看记录）是免费的。诊疗和治疗费用由您的医生决定，会在预约后以账单形式显示。',
        ],
        36 => [
            'keywords' => [
                0 => '我想和人工客服说话',
                1 => '和真人沟通',
                2 => '客户服务',
                3 => '支持团队',
            ],
            'answer' => '目前我无法通过此聊天将您转接给真人客服，但如果您在这里输入问题，我会尽力为您提供帮助。',
        ],
        37 => [
            'keywords' => [
                0 => '同一天两个预约',
                1 => '我可以预约多个吗',
                2 => '同一天多个预约',
            ],
            'answer' => '可以，您可以在同一天预约不同的医生。但不能在同一时间段与同一位医生预约两次。',
        ],
        38 => [
            'keywords' => [
                0 => '忘记带身份证',
                1 => '没有带证件',
                2 => '预约需要证件吗',
            ],
            'answer' => '建议您就诊时携带身份证件，但由于您的身份证号已登记在系统中，通常没有证件也可以就诊——最终由诊所决定。',
        ],
        39 => [
            'keywords' => [
                0 => '改期',
                1 => '更改日期',
                2 => '推迟预约',
            ],
            'answer' => '目前没有直接的“改期”功能，但您可以取消当前预约并重新预约新的日期/时间。取消并重新预约只需几秒钟。',
        ],
        40 => [
            'keywords' => [
                0 => '下载处方',
                1 => '下载pdf',
                2 => '下载文件',
                3 => '下载账单',
            ],
            'answer' => '您可以下载处方、账单和化验结果的PDF文件。前往“病历记录”，找到相应记录并点击下载图标。',
        ],
        41 => [
            'keywords' => [
                0 => '为家人预约',
                1 => '为孩子预约',
                2 => '为父母预约',
            ],
            'answer' => '由于每个账户仅属于一个人，您无法在同一账户下为家人预约。他们需要注册自己的账户。',
        ],
        42 => [
            'keywords' => [
                0 => '医生没来',
                1 => '医生取消了',
                2 => '医生取消预约怎么办',
            ],
            'answer' => '如果医生取消预约，该预约会自动变为“已取消”状态并通知您。之后您可以浏览医生列表重新预约。',
        ],
        43 => [
            'keywords' => [
                0 => '讲个笑话',
                1 => '说点有趣的',
            ],
            'answer' => '为什么医生从不打牌？因为他们总要检查病人！😄 好了说正经的，我能帮您做什么？',
        ],
        44 => [
            'keywords' => [
                0 => '天气怎么样',
                1 => '会下雨吗',
            ],
            'answer' => '很抱歉我不了解天气情况，我只负责您的健康预约！不过出门前带把伞总没错。',
        ],
        45 => [
            'keywords' => [
                0 => '预约提醒',
                1 => '提醒我',
                2 => '以免忘记',
            ],
            'answer' => '预约创建或状态更改时，系统会自动向您注册的邮箱发送通知。您也可以随时在控制面板查看所有预约。',
        ],
        46 => [
            'keywords' => [
                0 => 'sgk',
                1 => '社保',
                2 => '保险',
                3 => 'sgk 承担多少',
                4 => '报销',
            ],
            'answer' => '如果您已参加 SGK，医生开具账单时，SGK 承担的部分会自动计算。在付款页面，您可以分别看到总金额、SGK 承担金额和您需要支付的金额。
您的 SGK 状态会在“健康档案”页面以“已参加 SGK”或“未参加 SGK”标签显示。该信息只有管理员可以修改，如需变更请联系诊所。
如果您未参加 SGK，全部费用将由您承担。',
        ],
    ],
];
