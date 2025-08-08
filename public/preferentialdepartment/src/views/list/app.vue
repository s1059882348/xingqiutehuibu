<!--
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:00:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 16:08:47
 -->
<template>
    <div class="list-box">
        <van-cell v-for="(item, index) in htmlArr" :key="index" :title="item.name" is-link :url="item.url" />
    </div>
</template>
<script>
import "@/assets/js/common";
export default {
    name: 'htmlList',
    data() {
        return {
            htmlArr: [
                {
                    name: '登录页',
                    url: 'login.html',
                },
                {
                    name: '首页',
                    url: 'homePage.html',
                },
                {
                    name: '佣金支出',
                    url: 'commissionExpenses.html',
                },
                {
                    name: '订单详情',
                    url: 'orderDetail.html?entryType=0&id=1',
                },
                {
                    name: '审核列表',
                    url: 'auditList.html?entryType=0',
                },
            ]
        }
    },
}
</script>
<style lang="less" scoped>

</style>