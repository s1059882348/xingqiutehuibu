<!--
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:00:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 16:37:42
 -->
<template>
  <div class="login-box">
    <van-nav-bar class="header" title="佣金支出"
      left-arrow @click-left="onClickLeft" />
    <div class="date-box"
      @click="showDate = true">
      <div class="theDate">{{ getTheDate() }}</div>
      <van-icon name="arrow-down" />
    </div>
    <div class="content-box">
      <div class="item van-hairline--bottom"
        v-for="(item, i) in listArr"
        :key="i">
        <div class="left">
          <div class="orderBox">
            <div class="orderid">{{ item.order_sn }}</div>
            <van-button type="primary"
              color="#1677FF"
              plain
              round
              size="mini"
              @click="copyUrl(item.order_sn)">复制</van-button>
          </div>
          <div class="user-name">用户名：{{item.third_name}}</div>
          <div class="time">{{ item.complet_time }}</div>
        </div>
        <div class="price">{{ item.amount }}</div>
      </div>
    </div>
    <div class="footer">
      <div class="time">{{getTheDate() }}</div>
      <div class="chouPrice">平台扣点<span>¥{{ chouPrice }}</span></div>
      <div class="totalPrice">合计支出<span>¥{{ totalPrice }}</span></div>
    </div>
    <van-popup v-model="showDate"
      position="bottom">
      <van-datetime-picker v-model="currentDate"
        type="year-month"
        :min-date="minDate"
        :max-date="maxDate"
        :formatter="formatter"
        @cancel="showDate=false"
        @confirm="getData" />
    </van-popup>
  </div>
</template>
<script>
import { com } from '@/assets/js/common'
export default {
  data() {
    return {
      sessionid: '',
      minDate: new Date(2019, 0, 1),
      maxDate: new Date(),
      currentDate: new Date(),
      showDate: false,
      listArr: [],
      chouPrice: 20,
      totalPrice: 80
    }
  },
  created() {
    this.sessionid = localStorage.getItem('token');
    this.getData()
  },
  mounted() {
    // 这里是页面加载完成后
  },
  methods: {
    onClickLeft(){
      window.history.back()
    },
    getData() {
      let date = new Date(this.currentDate);
      let year = date.getFullYear();
      let month = date.getMonth() + 1;
      com.showLoading();
        this.$axios({
           method: 'post',
           url: '/appapi/shop/amount',
           data: {
               sessionid:this.sessionid,
               month:year+'-'+month
           }
        }).then(res => { // 正常接口返回
              console.log(res);
              com.closeLoading();
              this.listArr = [];
              if(res.data.error_code == 0){
                  this.listArr = this.listArr.concat(res.data.list);
                  this.chouPrice = res.data.point_money;
                  this.totalPrice = res.data.all_money;
              }else if(res.data.error_code == 1){
                  this.$toast(res.data.error_msg);
              }else if(res.data.error_code == 1001){
                  //跳转登录界面
                  location.href = "login.html"
              }
        }).catch(e => { // 错误信息
           //this.$toast("接口请求失败")
            com.closeLoading()
            console.log(e)
        })
      this.showDate = false
    },
    copyUrl(str) {
      const input = document.createElement('input')
      document.body.appendChild(input)
      input.setAttribute('value', str)
      input.select()
      if (document.execCommand('copy')) {
        document.execCommand('copy')
      }
      document.body.removeChild(input)
      this.$toast('复制成功')
    },
    getTheDate() {
      let date = new Date(this.currentDate)
      let year = date.getFullYear()
      let month = date.getMonth() + 1
      month = month < 10 ? '0' + month : month
      return year + '年' + month + '月'
    },
    formatter(type, val) {
      if (type === 'year') {
        return `${val}年`
      } else if (type === 'month') {
        return `${val}月`
      }
      return val
    }
  }
}
</script>
<style lang="less" scoped>
.login-box {
  height: 100%;
  background: #f5f5f5;
  font-family: PingFangSC-Medium, PingFang SC;
  display: flex;
  flex-direction: column;
  .header{
    /deep/ .van-nav-bar__title,/deep/ .van-icon{
      font-size: 16px;
      color: #333;
    }
    /deep/ .van-icon{
      font-size: 18px;
    }
  }
  .date-box {
    margin: 15px;
    width: 170px;
    height: 37px;
    background: rgba(255, 255, 255, 1);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 400;
    color: rgba(51, 51, 51, 1);
    line-height: 20px;
    .theDate {
      margin-right: 20px;
    }
    .van-icon {
      font-size: 16px;
    }
  }
  .content-box {
    flex: 1;
    overflow: hidden;
    overflow-y: auto;
    box-sizing: border-box;
    .item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px;
      padding-left: 12px;
      padding-right: 20px;
      background: #fff;

      .left {
        .orderBox {
          display: flex;
          align-items: center;
          font-size: 14px;
          font-weight: 400;
          color: rgba(147, 143, 143, 1);
          .van-button {
            margin-left: 10px;
          }
        }
        .user-name {
          font-size: 16px;
          font-weight: 400;
          color: rgba(51, 51, 51, 1);
          line-height: 24px;
        }
        .time {
          font-size: 14px;
          font-weight: 400;
          color: rgba(153, 153, 153, 1);
          line-height: 20px;
        }
      }
      .price {
        font-size: 16px;
        font-weight: 400;
        color: rgba(255, 88, 1, 1);
        line-height: 24px;
      }
    }
  }
  .footer {
    height: 70px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: space-around;
    .time {
      font-size: 14px;
      font-weight: 400;
      color: rgba(51, 51, 51, 1);
    }
    .chouPrice,
    .totalPrice {
      font-size: 12px;
      font-weight: 500;
      color: rgba(74, 74, 74, 1);
      span {
        color: #ff5801;
        margin-left: 8px;
      }
    }
  }
}
</style>